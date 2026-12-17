<?php

namespace Tests\Feature;

use App\Models\CourierProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class NearestCourierTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $response = $this->get(route('couriers.nearest', [
            'latitude' => 55.751244,
            'longitude' => 37.618423,
        ]));

        $response->assertRedirectToRoute('login');
    }

    public function test_returns_403_for_courier(): void
    {
        $courier = User::factory()->create();

        $response = $this->actingAs($courier)->getJson(route('couriers.nearest', [
            'latitude' => 55.751244,
            'longitude' => 37.618423,
        ]));

        $response->assertForbidden();
    }

    public function test_dispatcher_receives_online_couriers_sorted_by_distance(): void
    {
        $dispatcher = User::factory()->dispatcher()->create();
        $nearest = User::factory()->create(['name' => 'Ближний курьер']);
        $middle = User::factory()->create(['name' => 'Средний курьер']);
        $farthest = User::factory()->create(['name' => 'Дальний курьер']);
        CourierProfile::factory()->online()->for($farthest)->create([
            'last_latitude' => 55.761244,
            'last_longitude' => 37.618423,
        ]);
        CourierProfile::factory()->online()->for($nearest)->create([
            'last_latitude' => 55.751244,
            'last_longitude' => 37.618423,
        ]);
        CourierProfile::factory()->online()->for($middle)->create([
            'last_latitude' => 55.751244,
            'last_longitude' => 37.628423,
        ]);
        CourierProfile::factory()->online()->create([
            'last_latitude' => 55.751244,
            'last_longitude' => 37.618423,
            'is_online' => false,
        ]);
        CourierProfile::factory()->online()->create([
            'last_latitude' => null,
            'last_longitude' => null,
        ]);

        $response = $this->actingAs($dispatcher)->getJson(route('couriers.nearest', [
            'latitude' => 55.751244,
            'longitude' => 37.618423,
        ]));

        $response->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('data.0.id', $nearest->id)
            ->assertJsonPath('data.0.distance_km', 0)
            ->assertJsonPath('data.0.latitude', 55.751244)
            ->assertJsonPath('data.0.longitude', 37.618423)
            ->assertJsonPath('data.1.id', $middle->id)
            ->assertJsonPath('data.1.distance_km', 0.63)
            ->assertJsonPath('data.2.id', $farthest->id)
            ->assertJsonPath('data.2.distance_km', 1.11);
    }

    public function test_invalid_delivery_coordinates_return_validation_messages(): void
    {
        $dispatcher = User::factory()->dispatcher()->create();

        $response = $this->actingAs($dispatcher)->getJson(route('couriers.nearest'));

        $response->assertUnprocessable()->assertJsonValidationErrors([
            'latitude' => 'Укажите широту доставки.',
            'longitude' => 'Укажите долготу доставки.',
        ]);
    }
}
