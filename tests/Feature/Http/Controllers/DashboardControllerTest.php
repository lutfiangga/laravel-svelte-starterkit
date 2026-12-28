<?php

use App\Models\FirewallEvent;
use App\Models\FirewallRule;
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
        ->where('orders', null)->where('attacks', null)->where('places', null)->where('blocked', null)->has('messages'));
});

it('counts attacks per place, and the addresses blocked now per country', function () {
    $jakarta = ['country' => 'ID', 'region' => 'Jakarta', 'city' => 'Jakarta', 'latitude' => -6.2, 'longitude' => 106.8];
    $singapore = ['country' => 'SG', 'region' => null, 'city' => 'Singapore', 'latitude' => 1.3, 'longitude' => 103.8];
    FirewallEvent::factory()->create(['ip' => '203.0.113.1', ...$singapore, 'created_at' => now()->subDays(8)]);
    FirewallEvent::factory()->create(['ip' => '203.0.113.1', ...$jakarta]);
    FirewallEvent::factory()->create(['ip' => '203.0.113.2', ...$jakarta]);
    FirewallEvent::factory()->create(['ip' => '203.0.113.3', ...$singapore]);
    FirewallEvent::factory()->create(['ip' => '203.0.113.3', 'country' => null, 'latitude' => null, 'longitude' => null]);

    foreach (['203.0.113.1', '203.0.113.2', '198.51.100.0/24'] as $ip) {
        FirewallRule::factory()->create(['ip' => $ip, 'expires_at' => null]);
    }
    FirewallRule::factory()->create(['ip' => '203.0.113.3', 'expires_at' => now()->subMinute()]);
    FirewallRule::factory()->create(['ip' => '203.0.113.3', 'action' => 'allow', 'expires_at' => null]);

    $this->actingAs(User::factory()->admin()->create())->get('/app?days=7')->assertInertia(fn (AssertableInertia $page) => $page
        ->has('places', 2)->where('places.0.city', 'Jakarta')->where('places.0.total', 2)->where('places.1.total', 1)
        ->where('blocked', [['country' => 'ID', 'total' => 2], ['country' => null, 'total' => 1]]));
});

it('names the attacks of one place only when asked, and only to who may see them', function () {
    $this->seed(AccessSeeder::class);
    $place = ['country' => 'ID', 'region' => 'Jakarta', 'city' => 'Jakarta', 'latitude' => -6.2114, 'longitude' => 106.8446];
    FirewallEvent::factory()->create(['ip' => '203.0.113.1', 'user_agent' => 'curl/8.7.1', ...$place]);
    FirewallEvent::factory()->create(['ip' => '203.0.113.2', ...$place, 'created_at' => now()->subDays(8)]);
    FirewallEvent::factory()->create(['ip' => '203.0.113.3', ...$place, 'latitude' => 1.2897]);
    $query = '/app?days=7&latitude=-6.2114&longitude=106.8446';

    $this->actingAs(User::factory()->admin()->create())->get($query)->assertInertia(fn (AssertableInertia $page) => $page->missing('attackers')
        ->reloadOnly('attackers', fn (AssertableInertia $page) => $page->has('attackers', 1)->where('attackers.0.ip', '203.0.113.1')->where('attackers.0.device', 'curl/8.7.1')));

    $this->actingAs(User::factory()->create()->givePermissionTo('order.view'))->get($query)->assertInertia(fn (AssertableInertia $page) => $page
        ->reloadOnly('attackers', fn (AssertableInertia $page) => $page->where('attackers', [])));
});
