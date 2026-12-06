<?php

namespace Tests\Feature;

use App\Models\CourierProfile;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\User;
use App\UserRole;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_seeding_creates_dispatcher_couriers_and_demo_orders(): void
    {
        $this->seed();

        $this->assertDatabaseHas('users', [
            'email' => 'dispatcher@courier.test',
            'role' => UserRole::Dispatcher->value,
        ]);
        $this->assertSame(3, User::where('role', UserRole::Courier->value)->count());
        $this->assertSame(3, CourierProfile::count());
        $this->assertSame(3, Order::count());
        $this->assertSame(3, OrderStatusHistory::count());

        $courier = User::where('email', 'courier1@courier.test')->firstOrFail();
        $this->assertSame(UserRole::Courier, $courier->role);
        $this->assertNotNull($courier->courierProfile);
    }
}
