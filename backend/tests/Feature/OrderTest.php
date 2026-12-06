<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\User;
use App\OrderStatus;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class OrderTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_assigned_order_belongs_to_selected_courier(): void
    {
        $courier = User::factory()->create();

        $order = Order::factory()->assignedTo($courier)->create();

        $this->assertSame(OrderStatus::Assigned, $order->status);
        $this->assertTrue($order->courier->is($courier));
    }

    public function test_deleting_order_removes_its_status_history(): void
    {
        $order = Order::factory()->has(OrderStatusHistory::factory(), 'statusHistory')->create();

        $order->delete();

        $this->assertDatabaseMissing('order_status_histories', ['order_id' => $order->id]);
    }
}
