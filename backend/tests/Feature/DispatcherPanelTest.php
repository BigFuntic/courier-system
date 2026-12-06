<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class DispatcherPanelTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $response = $this->get(route('orders.index'));

        $response->assertRedirectToRoute('login');
    }

    public function test_dispatcher_can_log_in_to_web_panel(): void
    {
        $dispatcher = User::factory()->dispatcher()->create(['email' => 'dispatcher@example.test']);

        $response = $this->post(route('login.store'), [
            'email' => 'dispatcher@example.test',
            'password' => 'password',
        ]);

        $response->assertRedirectToRoute('orders.index');
        $this->assertAuthenticatedAs($dispatcher);
    }

    public function test_courier_cannot_log_in_to_web_panel(): void
    {
        User::factory()->create(['email' => 'courier@example.test']);

        $response = $this->from(route('login'))->post(route('login.store'), [
            'email' => 'courier@example.test',
            'password' => 'password',
        ]);

        $response->assertRedirectToRoute('login')->assertSessionHasErrors([
            'email' => 'Веб-панель доступна только диспетчеру.',
        ]);
        $this->assertGuest();
    }

    public function test_courier_session_cannot_access_dispatcher_routes(): void
    {
        $courier = User::factory()->create();

        $response = $this->actingAs($courier)->get(route('orders.index'));

        $response->assertForbidden();
    }

    public function test_order_list_filters_by_status(): void
    {
        $dispatcher = User::factory()->dispatcher()->create();
        $delivered = Order::factory()->create([
            'status' => 'delivered',
            'delivery_address' => 'Доставленный адрес',
        ]);
        Order::factory()->create(['delivery_address' => 'Новый адрес']);

        $response = $this->actingAs($dispatcher)->get(route('orders.index', ['status' => 'delivered']));

        $response->assertOk()->assertSee($delivered->delivery_address)->assertDontSee('Новый адрес');
    }
}
