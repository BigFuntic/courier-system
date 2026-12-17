<?php

namespace Tests\Feature;

use App\Models\CourierProfile;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class OrderCourierRouteTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $order = Order::factory()->create();

        $response = $this->get(route('orders.courier-route', $order));

        $response->assertRedirectToRoute('login');
    }

    public function test_returns_403_for_courier(): void
    {
        $courier = User::factory()->create();
        $order = Order::factory()->assignedTo($courier)->create();

        $response = $this->actingAs($courier)->getJson(route('orders.courier-route', $order));

        $response->assertForbidden();
    }

    public function test_returns_409_when_courier_is_not_assigned(): void
    {
        $dispatcher = User::factory()->dispatcher()->create();
        $order = Order::factory()->create();

        $response = $this->actingAs($dispatcher)->getJson(route('orders.courier-route', $order));

        $response->assertConflict()->assertJsonPath('message', 'Геопозиция курьера ещё не передана.');
    }

    public function test_returns_409_when_courier_location_is_unknown(): void
    {
        $dispatcher = User::factory()->dispatcher()->create();
        $courier = User::factory()->create();
        CourierProfile::factory()->online()->for($courier)->create([
            'last_latitude' => null,
            'last_longitude' => null,
        ]);
        $order = Order::factory()->assignedTo($courier)->create();

        $response = $this->actingAs($dispatcher)->getJson(route('orders.courier-route', $order));

        $response->assertConflict();
    }

    public function test_dispatcher_receives_courier_position_and_osrm_route(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'router.project-osrm.org/*' => Http::response([
                'code' => 'Ok',
                'routes' => [[
                    'distance' => 1250.4,
                    'duration' => 340,
                    'geometry' => [
                        'type' => 'LineString',
                        'coordinates' => [[37.6156, 55.7522], [37.618423, 55.751244]],
                    ],
                ]],
            ]),
        ]);
        $dispatcher = User::factory()->dispatcher()->create();
        $courier = User::factory()->create(['name' => 'Иван Курьеров']);
        CourierProfile::factory()->online()->for($courier)->create([
            'last_latitude' => 55.7522,
            'last_longitude' => 37.6156,
        ]);
        $order = Order::factory()->assignedTo($courier)->create([
            'delivery_latitude' => 55.751244,
            'delivery_longitude' => 37.618423,
        ]);

        $response = $this->actingAs($dispatcher)->getJson(route('orders.courier-route', $order));

        $response->assertOk()
            ->assertJsonPath('courier.name', 'Иван Курьеров')
            ->assertJsonPath('courier.latitude', 55.7522)
            ->assertJsonPath('courier.longitude', 37.6156)
            ->assertJsonPath('courier.is_online', true)
            ->assertJsonPath('route.distance_km', 1.25)
            ->assertJsonPath('route.duration_minutes', 5.7)
            ->assertJsonPath('route.geometry.coordinates.1', [37.618423, 55.751244]);
        Http::assertSent(fn (Request $request): bool => str_contains(
            $request->url(),
            '/route/v1/driving/37.6156,55.7522;37.618423,55.751244',
        ) && $request['overview'] === 'full' && $request['geometries'] === 'geojson');
    }

    public function test_returns_502_when_osrm_fails(): void
    {
        Http::fake([
            'router.project-osrm.org/*' => Http::response(['code' => 'Error'], 503),
        ]);
        $dispatcher = User::factory()->dispatcher()->create();
        $courier = User::factory()->create();
        CourierProfile::factory()->online()->for($courier)->create();
        $order = Order::factory()->assignedTo($courier)->create();

        $response = $this->actingAs($dispatcher)->getJson(route('orders.courier-route', $order));

        $response->assertStatus(502)->assertJsonPath('message', 'Не удалось построить маршрут. Попробуйте обновить позже.');
    }

    public function test_returns_502_when_osrm_connection_fails(): void
    {
        Http::fake([
            'router.project-osrm.org/*' => Http::failedConnection(),
        ]);
        $dispatcher = User::factory()->dispatcher()->create();
        $courier = User::factory()->create();
        CourierProfile::factory()->online()->for($courier)->create();
        $order = Order::factory()->assignedTo($courier)->create();

        $response = $this->actingAs($dispatcher)->getJson(route('orders.courier-route', $order));

        $response->assertStatus(502);
    }
}
