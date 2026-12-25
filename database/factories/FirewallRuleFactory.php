<?php

namespace Database\Factories;

use App\Models\FirewallRule;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FirewallRule>
 */
class FirewallRuleFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            // Reserved for documentation, so a made-up rule never blocks a real visitor.
            'ip' => '203.0.113.'.fake()->unique()->numberBetween(1, 254),
            'action' => 'block',
            'reason' => 'Otomatis: Mencari file rahasia',
            'expires_at' => fake()->randomElement([null, now()->addDay()]),
        ];
    }
}
