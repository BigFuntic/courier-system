<?php

namespace App\Http\Controllers;

use App\Http\Requests\CourierRequest;
use App\Models\User;
use App\UserRole;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CourierController extends Controller
{
    public function index(): View
    {
        $couriers = User::query()
            ->where('role', UserRole::Courier)
            ->with('courierProfile')
            ->withCount('orders')
            ->orderBy('name')
            ->get();

        return view('couriers.index', compact('couriers'));
    }

    public function create(): View
    {
        return view('couriers.create');
    }

    public function store(CourierRequest $request): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($data): void {
            $courier = User::query()->create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
                'role' => UserRole::Courier,
            ]);

            $courier->courierProfile()->create($this->profileData($data));
        });

        return redirect()->route('couriers.index')->with('success', 'Курьер добавлен.');
    }

    public function edit(User $courier): View
    {
        abort_unless($courier->isCourier(), 404);
        $courier->load('courierProfile');

        return view('couriers.edit', compact('courier'));
    }

    public function update(CourierRequest $request, User $courier): RedirectResponse
    {
        abort_unless($courier->isCourier(), 404);
        $data = $request->validated();

        DB::transaction(function () use ($courier, $data): void {
            $courier->update([
                'name' => $data['name'],
                'email' => $data['email'],
                ...(filled($data['password'] ?? null) ? ['password' => $data['password']] : []),
            ]);

            $courier->courierProfile()->updateOrCreate([], $this->profileData($data));
        });

        return redirect()->route('couriers.index')->with('success', 'Данные курьера обновлены.');
    }

    public function destroy(User $courier): RedirectResponse
    {
        abort_unless($courier->isCourier(), 404);

        if ($courier->orders()->exists()) {
            return back()->with('error', 'У курьера есть заказы. Сначала удалите или переназначьте их.');
        }

        $courier->delete();

        return redirect()->route('couriers.index')->with('success', 'Курьер удалён.');
    }

    private function profileData(array $data): array
    {
        return [
            'is_online' => (bool) ($data['is_online'] ?? false),
            'last_latitude' => $data['last_latitude'] ?? null,
            'last_longitude' => $data['last_longitude'] ?? null,
            'last_location_at' => isset($data['last_latitude'], $data['last_longitude']) ? now() : null,
        ];
    }
}
