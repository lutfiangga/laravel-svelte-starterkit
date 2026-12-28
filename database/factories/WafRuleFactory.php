<?php

namespace Database\Factories;

use App\Models\WafRule;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WafRule>
 */
class WafRuleFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->bothify('Aturan ####??'),
            'target' => 'address',
            'type' => 'contains',
            'pattern' => fake()->unique()->bothify('/jebakan-####??'),
            'action' => 'block',
            'status' => 'active',
        ];
    }
}
