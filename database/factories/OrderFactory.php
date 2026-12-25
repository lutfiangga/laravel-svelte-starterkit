<?php

namespace Database\Factories;

use App\Models\Order;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'number' => fake()->unique()->bothify('ORD-######'),
            'customer' => fake()->name(),
            'email' => fake()->safeEmail(),
            'total' => fake()->numberBetween(20, 3000) * 1000,
            'status' => fake()->randomElement(array_keys(Order::STATUSES)),
        ];
    }
}
