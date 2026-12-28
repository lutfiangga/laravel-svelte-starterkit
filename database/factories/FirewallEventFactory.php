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
                ['country' => 'ID', 'region' => 'Yogyakarta', 'city' => 'Yogyakarta', 'latitude' => -7.8014, 'longitude' => 110.3647],
                ['country' => 'ID', 'region' => 'Jakarta', 'city' => 'Jakarta', 'latitude' => -6.2114, 'longitude' => 106.8446],
                ['country' => 'SG', 'region' => null, 'city' => 'Singapore', 'latitude' => 1.2897, 'longitude' => 103.8501],
                ['country' => 'DE', 'region' => 'Hesse', 'city' => 'Frankfurt', 'latitude' => 50.1109, 'longitude' => 8.6821],
            ]),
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
