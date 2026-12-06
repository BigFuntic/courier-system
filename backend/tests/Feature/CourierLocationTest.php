<?php

namespace Tests\Feature;

use App\Models\CourierProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CourierLocationTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_returns_401_when_token_is_missing(): void
    {
        $response = $this->postJson('/api/location', [
            'latitude' => 55.7558,
            'longitude' => 37.6173,
        ]);

        $response->assertUnauthorized();
        $this->assertDatabaseCount('courier_profiles', 0);
    }

    public function test_returns_403_for_dispatcher_token(): void
    {
        $dispatcher = User::factory()->dispatcher()->create();

        $response = $this->actingAs($dispatcher, 'sanctum')->postJson('/api/location', [
            'latitude' => 55.7558,
            'longitude' => 37.6173,
        ]);

        $response->assertForbidden();
        $this->assertDatabaseCount('courier_profiles', 0);
    }

    public function test_courier_updates_location_and_becomes_online(): void
    {
        $this->freezeTime();
        $courier = User::factory()->create();
        CourierProfile::factory()->for($courier)->create([
            'is_online' => false,
            'last_latitude' => 55.7,
            'last_longitude' => 37.5,
        ]);

        $response = $this->actingAs($courier, 'sanctum')->postJson('/api/location', [
            'latitude' => 55.7558,
            'longitude' => 37.6173,
        ]);

        $response->assertOk()
            ->assertJsonPath('location.latitude', 55.7558)
            ->assertJsonPath('location.longitude', 37.6173)
            ->assertJsonPath('location.updated_at', now()->startOfSecond()->toISOString());
        $this->assertDatabaseHas('courier_profiles', [
            'user_id' => $courier->id,
            'is_online' => true,
            'last_latitude' => 55.7558,
            'last_longitude' => 37.6173,
        ]);
        $this->assertSame(1, $courier->courierProfile()->count());
    }

    public function test_empty_coordinates_return_validation_messages_and_save_nothing(): void
    {
        $courier = User::factory()->create();

        $response = $this->actingAs($courier, 'sanctum')->postJson('/api/location', []);

        $response->assertUnprocessable()->assertJsonValidationErrors([
            'latitude' => 'Передайте широту.',
            'longitude' => 'Передайте долготу.',
        ]);
        $this->assertDatabaseCount('courier_profiles', 0);
    }

    #[DataProvider('invalidCoordinates')]
    public function test_invalid_coordinates_return_validation_message(array $payload, string $field, string $message): void
    {
        $courier = User::factory()->create();

        $response = $this->actingAs($courier, 'sanctum')->postJson('/api/location', $payload);

        $response->assertUnprocessable()->assertJsonValidationErrors([$field => $message]);
        $this->assertDatabaseCount('courier_profiles', 0);
    }

    public static function invalidCoordinates(): array
    {
        return [
            'latitude is not numeric' => [['latitude' => 'north', 'longitude' => 37.6173], 'latitude', 'Широта должна быть числом.'],
            'latitude is out of range' => [['latitude' => 90.1, 'longitude' => 37.6173], 'latitude', 'Широта должна быть от -90 до 90.'],
            'longitude is not numeric' => [['latitude' => 55.7558, 'longitude' => 'east'], 'longitude', 'Долгота должна быть числом.'],
            'longitude is out of range' => [['latitude' => 55.7558, 'longitude' => 180.1], 'longitude', 'Долгота должна быть от -180 до 180.'],
        ];
    }
}
