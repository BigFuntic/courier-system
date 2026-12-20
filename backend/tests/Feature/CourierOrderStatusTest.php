<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use App\OrderStatus;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CourierOrderStatusTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_returns_401_when_token_is_missing(): void
    {
        $order = Order::factory()->create();

        $response = $this->patchJson("/api/orders/{$order->id}/status", ['status' => 'accepted']);

        $response->assertUnauthorized();
    }

    public function test_returns_403_for_dispatcher(): void
    {
        $dispatcher = User::factory()->dispatcher()->create();
        $order = Order::factory()->create();

        $response = $this->actingAs($dispatcher, 'sanctum')->patchJson("/api/orders/{$order->id}/status", [
            'status' => 'accepted',
        ]);

        $response->assertForbidden();
    }

    public function test_returns_404_for_order_of_another_courier(): void
    {
        $courier = User::factory()->create();
        $otherCourier = User::factory()->create();
        $order = Order::factory()->assignedTo($otherCourier)->create();

        $response = $this->actingAs($courier, 'sanctum')->patchJson("/api/orders/{$order->id}/status", [
            'status' => 'accepted',
        ]);

        $response->assertNotFound();
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'assigned']);
    }

    public function test_courier_completes_full_order_lifecycle_with_history(): void
    {
        $this->freezeTime();
        $courier = User::factory()->create();
        $order = Order::factory()->assignedTo($courier)->create();

        $acceptedResponse = $this->actingAs($courier, 'sanctum')->patchJson("/api/orders/{$order->id}/status", [
            'status' => 'accepted',
        ]);
        $transitResponse = $this->actingAs($courier, 'sanctum')->patchJson("/api/orders/{$order->id}/status", [
            'status' => 'in_transit',
        ]);
        $deliveredResponse = $this->actingAs($courier, 'sanctum')->patchJson("/api/orders/{$order->id}/status", [
            'status' => 'delivered',
        ]);

        $acceptedResponse->assertOk()->assertJsonPath('data.status', 'accepted');
        $transitResponse->assertOk()->assertJsonPath('data.status', 'in_transit');
        $deliveredResponse->assertOk()->assertJsonPath('data.status', 'delivered');
        $order->refresh();
        $this->assertSame(OrderStatus::Delivered, $order->status);
        $this->assertSame(now()->startOfSecond()->toDateTimeString(), $order->accepted_at->toDateTimeString());
        $this->assertSame(now()->startOfSecond()->toDateTimeString(), $order->delivered_at->toDateTimeString());
        $this->assertDatabaseCount('order_status_histories', 3);
        $this->assertDatabaseHas('order_status_histories', [
            'order_id' => $order->id,
            'user_id' => $courier->id,
            'from_status' => 'assigned',
            'to_status' => 'accepted',
        ]);
        $this->assertDatabaseHas('order_status_histories', [
            'order_id' => $order->id,
            'user_id' => $courier->id,
            'from_status' => 'accepted',
            'to_status' => 'in_transit',
        ]);
        $this->assertDatabaseHas('order_status_histories', [
            'order_id' => $order->id,
            'user_id' => $courier->id,
            'from_status' => 'in_transit',
            'to_status' => 'delivered',
        ]);
    }

    #[DataProvider('invalidTransitions')]
    public function test_invalid_transition_is_rejected_without_changes(OrderStatus $current, string $target): void
    {
        $courier = User::factory()->create();
        $order = Order::factory()->assignedTo($courier)->create(['status' => $current]);

        $response = $this->actingAs($courier, 'sanctum')->patchJson("/api/orders/{$order->id}/status", [
            'status' => $target,
        ]);

        $response->assertUnprocessable()->assertJsonValidationErrors([
            'status' => 'Этот переход статуса недоступен для заказа.',
        ]);
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => $current->value]);
        $this->assertDatabaseCount('order_status_histories', 0);
    }

    public static function invalidTransitions(): array
    {
        return [
            'skipping accepted status' => [OrderStatus::Assigned, 'in_transit'],
            'moving backwards' => [OrderStatus::Delivered, 'accepted'],
        ];
    }

    public function test_status_outside_courier_actions_returns_validation_message(): void
    {
        $courier = User::factory()->create();
        $order = Order::factory()->assignedTo($courier)->create();

        $response = $this->actingAs($courier, 'sanctum')->patchJson("/api/orders/{$order->id}/status", [
            'status' => 'rejected',
        ]);

        $response->assertUnprocessable()->assertJsonValidationErrors([
            'status' => 'Этот статус нельзя установить из мобильного приложения.',
        ]);
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'assigned']);
    }

    public function test_repeating_current_status_does_not_duplicate_history(): void
    {
        $courier = User::factory()->create();
        $order = Order::factory()->assignedTo($courier)->create(['status' => OrderStatus::Accepted]);

        $response = $this->actingAs($courier, 'sanctum')->patchJson("/api/orders/{$order->id}/status", [
            'status' => 'accepted',
        ]);

        $response->assertOk()->assertJsonPath('data.status', 'accepted');
        $this->assertDatabaseCount('order_status_histories', 0);
    }
}
