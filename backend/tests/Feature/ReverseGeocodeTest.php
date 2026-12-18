<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ReverseGeocodeTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $response = $this->get(route('geocoding.reverse'));

        $response->assertRedirectToRoute('login');
    }

    public function test_returns_403_for_courier(): void
    {
        $courier = User::factory()->create();

        $response = $this->actingAs($courier)->getJson(route('geocoding.reverse'));

        $response->assertForbidden();
    }

    public function test_dispatcher_receives_address_for_coordinates(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'nominatim.openstreetmap.org/*' => Http::response([
                'display_name' => 'Мясницкая улица, 3, Москва, Россия',
            ]),
        ]);
        $dispatcher = User::factory()->dispatcher()->create();

        $response = $this->actingAs($dispatcher)->getJson(route('geocoding.reverse', [
            'latitude' => 55.761,
            'longitude' => 37.615,
        ]));

        $response->assertOk()->assertJsonPath('address', 'Мясницкая улица, 3, Москва, Россия');
        Http::assertSent(fn (Request $request): bool => $request['format'] === 'jsonv2'
            && $request['lat'] === '55.761'
            && $request['lon'] === '37.615'
            && $request['zoom'] === 18
            && $request['accept-language'] === 'ru'
            && $request->header('User-Agent')[0] === 'MetkaCourierPractice/1.0 (educational project)');
    }

    public function test_missing_coordinates_return_validation_messages(): void
    {
        $dispatcher = User::factory()->dispatcher()->create();

        $response = $this->actingAs($dispatcher)->getJson(route('geocoding.reverse'));

        $response->assertUnprocessable()->assertJsonValidationErrors([
            'latitude' => 'Укажите широту.',
            'longitude' => 'Укажите долготу.',
        ]);
    }

    public function test_returns_404_when_address_is_not_found(): void
    {
        Http::fake([
            'nominatim.openstreetmap.org/*' => Http::response([]),
        ]);
        $dispatcher = User::factory()->dispatcher()->create();

        $response = $this->actingAs($dispatcher)->getJson(route('geocoding.reverse', [
            'latitude' => 0,
            'longitude' => 0,
        ]));

        $response->assertNotFound()->assertJsonPath('message', 'Для этой точки адрес не найден. Введите его вручную.');
    }

    public function test_returns_502_when_nominatim_is_unavailable(): void
    {
        Http::fake([
            'nominatim.openstreetmap.org/*' => Http::response([], 503),
        ]);
        $dispatcher = User::factory()->dispatcher()->create();

        $response = $this->actingAs($dispatcher)->getJson(route('geocoding.reverse', [
            'latitude' => 55.761,
            'longitude' => 37.615,
        ]));

        $response->assertStatus(502)->assertJsonPath('message', 'Сервис адресов временно недоступен. Введите адрес вручную.');
    }
}
