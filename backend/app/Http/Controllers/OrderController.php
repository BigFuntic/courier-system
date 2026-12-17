<?php

namespace App\Http\Controllers;

use App\Http\Requests\OrderRequest;
use App\Models\Order;
use App\Models\User;
use App\OrderStatus;
use App\UserRole;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::enum(OrderStatus::class)],
        ]);

        $orders = Order::query()
            ->with('courier')
            ->when($filters['status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        $statusCounts = Order::query()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return view('orders.index', compact('orders', 'statusCounts'));
    }

    public function create(): View
    {
        return view('orders.create', ['couriers' => $this->couriers()]);
    }

    public function store(OrderRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $status = empty($data['courier_id']) ? OrderStatus::NewOrder : OrderStatus::Assigned;

        $order = DB::transaction(function () use ($data, $status, $request): Order {
            $order = Order::query()->create([
                ...$data,
                'status' => $status,
                'assigned_at' => $status === OrderStatus::Assigned ? now() : null,
            ]);

            $order->statusHistory()->create([
                'user_id' => $request->user()->id,
                'to_status' => $status,
            ]);

            return $order;
        });

        return redirect()->route('orders.show', $order)->with('success', 'Заказ создан.');
    }

    public function show(Order $order): View
    {
        $order->load(['courier.courierProfile', 'statusHistory.changedBy']);

        return view('orders.show', compact('order'));
    }

    public function edit(Order $order): View
    {
        return view('orders.edit', [
            'order' => $order,
            'couriers' => $this->couriers(),
        ]);
    }

    public function update(OrderRequest $request, Order $order): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($order, $data, $request): void {
            $oldStatus = $order->status;
            $newCourierId = isset($data['courier_id']) ? (int) $data['courier_id'] : null;
            $courierChanged = $order->courier_id !== $newCourierId;
            $status = $order->status;
            $assignedAt = $order->assigned_at;

            if ($courierChanged) {
                $status = empty($data['courier_id']) ? OrderStatus::NewOrder : OrderStatus::Assigned;
                $assignedAt = empty($data['courier_id']) ? null : now();
                $order->accepted_at = null;
                $order->delivered_at = null;
            }

            $order->update([
                ...$data,
                'status' => $status,
                'assigned_at' => $assignedAt,
                'accepted_at' => $order->accepted_at,
                'delivered_at' => $order->delivered_at,
            ]);

            if ($courierChanged || $oldStatus !== $status) {
                $order->statusHistory()->create([
                    'user_id' => $request->user()->id,
                    'from_status' => $oldStatus,
                    'to_status' => $status,
                ]);
            }
        });

        return redirect()->route('orders.show', $order)->with('success', 'Заказ обновлён.');
    }

    public function destroy(Order $order): RedirectResponse
    {
        $order->delete();

        return redirect()->route('orders.index')->with('success', 'Заказ удалён.');
    }

    private function couriers(): Collection
    {
        return User::query()
            ->where('role', UserRole::Courier)
            ->with('courierProfile')
            ->orderBy('name')
            ->get();
    }
}
