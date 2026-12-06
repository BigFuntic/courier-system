<?php

namespace Database\Factories;

use App\Models\CourierProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CourierProfile>
 */
class CourierProfileFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'is_online' => false,
            'last_latitude' => fake()->latitude(55.55, 55.95),
            'last_longitude' => fake()->longitude(37.3, 37.9),
            'last_location_at' => now(),
        ];
    }

    public function online(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_online' => true,
            'last_location_at' => now(),
        ]);
    }
}
