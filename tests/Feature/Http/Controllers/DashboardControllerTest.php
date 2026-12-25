<?php

use App\Models\Order;
use App\Models\User;
use Database\Seeders\AccessSeeder;
use Inertia\Testing\AssertableInertia;

it('adds up paid orders of the chosen range and compares them with the range before', function () {
    Order::factory()->create(['status' => 'paid', 'total' => 100, 'created_at' => now()]);
    Order::factory()->create(['status' => 'done', 'total' => 50, 'created_at' => now()->subDays(6)]);
    Order::factory()->create(['status' => 'cancelled', 'total' => 999, 'created_at' => now()]);
    Order::factory()->create(['status' => 'paid', 'total' => 30, 'created_at' => now()->subDays(7)]);
    Order::factory()->create(['status' => 'paid', 'total' => 999, 'created_at' => now()->subDays(14)]);

    $this->actingAs(User::factory()->admin()->create())->get('/app?days=7')->assertInertia(fn (AssertableInertia $page) => $page
        ->where('days', 7)
        ->has('metrics.0.daily', 7)
        ->where('metrics.0.total', 150)
        ->where('metrics.0.previous', 30)
        ->where('metrics.0.daily.6.total', 100)
        ->where('metrics.1.total', 3));
});

it('ignores a range that is not offered', function () {
    $this->actingAs(User::factory()->admin()->create())->get('/app?days=9999')
        ->assertInertia(fn (AssertableInertia $page) => $page->where('days', 14));
});

it('shows only what the user may see', function () {
    $this->seed(AccessSeeder::class);
    $user = User::factory()->create()->givePermissionTo('contact-message.view');

    $this->actingAs($user)->get('/app')->assertInertia(fn (AssertableInertia $page) => $page
        ->has('metrics', 1)->where('metrics.0.key', 'messages')
        ->where('orders', null)->where('attacks', null)->has('messages'));
});
