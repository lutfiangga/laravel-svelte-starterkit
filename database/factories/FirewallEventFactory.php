<?php

namespace Database\Factories;

use App\Models\FirewallEvent;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FirewallEvent>
 */
class FirewallEventFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'ip' => '203.0.113.'.fake()->numberBetween(1, 254),
            'method' => 'GET',
            'user_agent' => fake()->userAgent(),
            ...fake()->randomElement([
                ['reason' => 'Mencari file rahasia', 'path' => '/.env'],
                ['reason' => 'Mencari file rahasia', 'path' => '/.git/config'],
                ['reason' => 'Mencari celah aplikasi lain', 'path' => '/wp-login.php'],
                ['reason' => 'SQL injection', 'path' => "/?id=1' or 1=1"],
                ['reason' => 'Percobaan masuk berulang', 'path' => '/login', 'method' => 'POST'],
            ]),
        ];
    }
}
