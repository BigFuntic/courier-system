<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\OrderStatusRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\OrderStatus;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderStatusController extends Controller
{
    public function update(OrderStatusRequest $request, Order $order): OrderResource
    {
        $order = Order::query()
            ->where('courier_id', $request->user()->id)
            ->findOrFail($order->id);
        $requestedStatus = OrderStatus::from($request->validated('status'));

        if ($order->status === $requestedStatus) {
            return new OrderResource($order);
        }

        $nextStatus = $order->status->nextForCourier();

        if ($nextStatus !== $requestedStatus) {
            throw ValidationException::withMessages([
                'status' => 'Этот переход статуса недоступен для заказа.',
            ]);
        }

        DB::transaction(function () use ($order, $requestedStatus, $request): void {
            $oldStatus = $order->status;
            $order->update([
                'status' => $requestedStatus,
                'accepted_at' => $requestedStatus === OrderStatus::Accepted ? now() : $order->accepted_at,
                'delivered_at' => $requestedStatus === OrderStatus::Delivered ? now() : $order->delivered_at,
            ]);

            $order->statusHistory()->create([
                'user_id' => $request->user()->id,
                'from_status' => $oldStatus,
                'to_status' => $requestedStatus,
            ]);
        });

        return new OrderResource($order);
    }
}
