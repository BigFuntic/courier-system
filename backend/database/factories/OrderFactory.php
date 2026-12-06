<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\User;
use App\OrderStatus;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    public function definition(): array
    {
        return [
            'courier_id' => null,
            'customer_name' => fake()->name(),
            'customer_phone' => fake()->numerify('+7##########'),
            'delivery_address' => fake()->streetAddress(),
            'delivery_latitude' => fake()->latitude(55.55, 55.95),
            'delivery_longitude' => fake()->longitude(37.3, 37.9),
            'status' => OrderStatus::NewOrder,
            'assigned_at' => null,
            'accepted_at' => null,
            'delivered_at' => null,
        ];
    }

    public function assignedTo(User $courier): static
    {
        return $this->state(fn (array $attributes) => [
            'courier_id' => $courier->id,
            'status' => OrderStatus::Assigned,
            'assigned_at' => now(),
        ]);
    }
}
