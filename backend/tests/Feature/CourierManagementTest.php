<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use App\UserRole;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class CourierManagementTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_dispatcher_creates_courier_with_profile(): void
    {
        $dispatcher = User::factory()->dispatcher()->create();

        $response = $this->actingAs($dispatcher)->post(route('couriers.store'), [
            'name' => 'Иван Петров',
            'email' => 'ivan@example.test',
            'password' => 'secret-password',
            'password_confirmation' => 'secret-password',
            'is_online' => '1',
            'last_latitude' => '55.751244',
            'last_longitude' => '37.618423',
        ]);

        $response->assertRedirectToRoute('couriers.index');
        $courier = User::query()->where('email', 'ivan@example.test')->sole();
        $this->assertSame(UserRole::Courier, $courier->role);
        $this->assertDatabaseHas('courier_profiles', [
            'user_id' => $courier->id,
            'is_online' => true,
            'last_latitude' => 55.751244,
            'last_longitude' => 37.618423,
        ]);
    }

    public function test_dispatcher_updates_courier_without_replacing_password(): void
    {
        $dispatcher = User::factory()->dispatcher()->create();
        $courier = User::factory()->create(['name' => 'Старое имя']);
        $originalPassword = $courier->password;

        $response = $this->actingAs($dispatcher)->put(route('couriers.update', $courier), [
            'name' => 'Новое имя',
            'email' => $courier->email,
            'is_online' => '1',
        ]);

        $response->assertRedirectToRoute('couriers.index');
        $courier->refresh();
        $this->assertSame('Новое имя', $courier->name);
        $this->assertSame($originalPassword, $courier->password);
        $this->assertTrue($courier->courierProfile->is_online);
    }

    public function test_courier_with_orders_cannot_be_deleted(): void
    {
        $dispatcher = User::factory()->dispatcher()->create();
        $courier = User::factory()->create();
        Order::factory()->assignedTo($courier)->create();

        $response = $this->actingAs($dispatcher)->from(route('couriers.index'))->delete(route('couriers.destroy', $courier));

        $response->assertRedirectToRoute('couriers.index')->assertSessionHas('error', 'У курьера есть заказы. Сначала удалите или переназначьте их.');
        $this->assertModelExists($courier);
    }
}
