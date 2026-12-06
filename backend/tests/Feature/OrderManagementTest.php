<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use App\OrderStatus;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class OrderManagementTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_dispatcher_creates_assigned_order_with_status_history(): void
    {
        $dispatcher = User::factory()->dispatcher()->create();
        $courier = User::factory()->create();

        $response = $this->actingAs($dispatcher)->post(route('orders.store'), [
            'customer_name' => 'Анна Смирнова',
            'customer_phone' => '+79991234567',
            'delivery_address' => 'Тверская улица, 10',
            'delivery_latitude' => '55.7610000',
            'delivery_longitude' => '37.6150000',
            'courier_id' => $courier->id,
        ]);

        $order = Order::query()->sole();
        $response->assertRedirectToRoute('orders.show', $order);
        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'courier_id' => $courier->id,
            'status' => 'assigned',
            'delivery_address' => 'Тверская улица, 10',
        ]);
        $this->assertDatabaseHas('order_status_histories', [
            'order_id' => $order->id,
            'user_id' => $dispatcher->id,
            'to_status' => 'assigned',
        ]);
    }

    public function test_empty_order_returns_validation_messages_and_creates_nothing(): void
    {
        $dispatcher = User::factory()->dispatcher()->create();

        $response = $this->actingAs($dispatcher)->from(route('orders.create'))->post(route('orders.store'), []);

        $response->assertRedirectToRoute('orders.create')->assertSessionHasErrors([
            'customer_name' => 'Введите имя получателя.',
            'customer_phone' => 'Введите телефон получателя.',
            'delivery_address' => 'Введите адрес доставки.',
        ]);
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_reassigning_order_updates_courier_and_records_history(): void
    {
        $dispatcher = User::factory()->dispatcher()->create();
        $firstCourier = User::factory()->create();
        $secondCourier = User::factory()->create();
        $order = Order::factory()->assignedTo($firstCourier)->create();

        $response = $this->actingAs($dispatcher)->put(route('orders.update', $order), [
            'customer_name' => $order->customer_name,
            'customer_phone' => $order->customer_phone,
            'delivery_address' => $order->delivery_address,
            'delivery_latitude' => $order->delivery_latitude,
            'delivery_longitude' => $order->delivery_longitude,
            'courier_id' => $secondCourier->id,
        ]);

        $response->assertRedirectToRoute('orders.show', $order);
        $order->refresh();
        $this->assertSame($secondCourier->id, $order->courier_id);
        $this->assertSame(OrderStatus::Assigned, $order->status);
        $this->assertDatabaseHas('order_status_histories', [
            'order_id' => $order->id,
            'user_id' => $dispatcher->id,
            'from_status' => 'assigned',
            'to_status' => 'assigned',
        ]);
    }

    public function test_dispatcher_deletes_order_and_history(): void
    {
        $dispatcher = User::factory()->dispatcher()->create();
        $order = Order::factory()->create();
        $order->statusHistory()->create(['to_status' => OrderStatus::NewOrder]);

        $response = $this->actingAs($dispatcher)->delete(route('orders.destroy', $order));

        $response->assertRedirectToRoute('orders.index');
        $this->assertDatabaseMissing('orders', ['id' => $order->id]);
        $this->assertDatabaseMissing('order_status_histories', ['order_id' => $order->id]);
    }

    public function test_order_page_escapes_customer_provided_text(): void
    {
        $dispatcher = User::factory()->dispatcher()->create();
        $order = Order::factory()->create([
            'customer_name' => "<script>alert('name')</script>",
            'customer_phone' => "<script>alert('phone')</script>",
            'delivery_address' => "<script>alert('address')</script>",
        ]);

        $response = $this->actingAs($dispatcher)->get(route('orders.show', $order));

        $response->assertOk()
            ->assertSee('&lt;script&gt;alert(&#039;name&#039;)&lt;/script&gt;', false)
            ->assertSee('&lt;script&gt;alert(&#039;phone&#039;)&lt;/script&gt;', false)
            ->assertSee('&lt;script&gt;alert(&#039;address&#039;)&lt;/script&gt;', false)
            ->assertDontSee("<script>alert('name')</script>", false)
            ->assertDontSee("<script>alert('phone')</script>", false)
            ->assertDontSee("<script>alert('address')</script>", false);
    }
}
