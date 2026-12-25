<?php

namespace Database\Factories;

use App\Models\Activity;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Activity>
 */
class ActivityFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'action' => 'updated',
            ...fake()->randomElement([
                ['subject' => 'product', 'title' => 'Kopi Gayo 250 g', 'fields' => ['price', 'stock']],
                ['subject' => 'product', 'title' => 'Teh Melati 100 g', 'fields' => ['status']],
                ['subject' => 'order', 'title' => 'ORD-204518', 'fields' => ['status']],
                ['subject' => 'category', 'title' => 'Camilan', 'fields' => ['description']],
                ['action' => 'created', 'subject' => 'product', 'title' => 'Sambal Roa 100 g'],
                ['action' => 'deleted', 'subject' => 'contact-message', 'title' => 'Sari Wulandari'],
                ['action' => 'exported', 'subject' => 'order', 'title' => ''],
            ]),
        ];
    }
}
