<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use App\OrderStatus;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class CourierOrdersApiTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_returns_401_when_token_is_missing(): void
    {
        $response = $this->getJson('/api/orders');

        $response->assertUnauthorized();
    }

    public function test_courier_receives_only_own_orders(): void
    {
        $courier = User::factory()->create();
        $otherCourier = User::factory()->create();
        $ownOrder = Order::factory()->assignedTo($courier)->create();
        Order::factory()->assignedTo($otherCourier)->create();

        $response = $this->actingAs($courier, 'sanctum')->getJson('/api/orders');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $ownOrder->id)
            ->assertJsonPath('data.0.status', 'assigned')
            ->assertJsonPath('data.0.status_label', 'Назначен');
    }

    public function test_courier_filters_orders_by_status(): void
    {
        $courier = User::factory()->create();
        $delivered = Order::factory()->assignedTo($courier)->create(['status' => OrderStatus::Delivered]);
        Order::factory()->assignedTo($courier)->create();

        $response = $this->actingAs($courier, 'sanctum')->getJson('/api/orders?status=delivered');

        $response->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $delivered->id);
    }

    public function test_returns_403_for_dispatcher_token(): void
    {
        $dispatcher = User::factory()->dispatcher()->create();

        $response = $this->actingAs($dispatcher, 'sanctum')->getJson('/api/orders');

        $response->assertForbidden();
    }
}
