<?php

namespace Tests\Feature;

use App\Models\CourierProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class ApiAuthenticationTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_courier_with_valid_credentials_receives_token(): void
    {
        $courier = User::factory()->create(['email' => 'courier@example.test']);

        $response = $this->postJson('/api/login', [
            'email' => 'courier@example.test',
            'password' => 'password',
            'device_name' => 'Test phone',
        ]);

        $response->assertOk()
            ->assertJsonPath('user.id', $courier->id)
            ->assertJsonPath('user.email', 'courier@example.test')
            ->assertJsonStructure(['token', 'user' => ['id', 'name', 'email', 'role']]);
        $this->assertDatabaseCount('personal_access_tokens', 1);
    }

    public function test_returns_422_for_invalid_credentials_without_creating_token(): void
    {
        User::factory()->create(['email' => 'courier@example.test']);

        $response = $this->postJson('/api/login', [
            'email' => 'courier@example.test',
            'password' => 'wrong-password',
            'device_name' => 'Test phone',
        ]);

        $response->assertUnprocessable()->assertJsonValidationErrors([
            'email' => 'Неверная почта или пароль.',
        ]);
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_logout_marks_courier_offline(): void
    {
        $courier = User::factory()->create();
        CourierProfile::factory()->online()->for($courier)->create();

        $response = $this->actingAs($courier, 'sanctum')->postJson('/api/logout');

        $response->assertOk();
        $this->assertDatabaseHas('courier_profiles', [
            'user_id' => $courier->id,
            'is_online' => false,
        ]);
    }

    public function test_returns_403_when_dispatcher_tries_mobile_login(): void
    {
        User::factory()->dispatcher()->create(['email' => 'dispatcher@example.test']);

        $response = $this->postJson('/api/login', [
            'email' => 'dispatcher@example.test',
            'password' => 'password',
            'device_name' => 'Test phone',
        ]);

        $response->assertForbidden()->assertJsonPath('message', 'Мобильное приложение доступно только курьерам.');
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }
}
