<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(AccessSeeder::class);

        // The factory password is public knowledge. In production use: php artisan make:admin
        if (! app()->isProduction() && User::withTrashed()->where('email', 'test@example.com')->doesntExist()) {
            User::factory()->admin()->create(['name' => 'Test User', 'email' => 'test@example.com']);
            $this->call(DemoSeeder::class);
        }
    }
}
