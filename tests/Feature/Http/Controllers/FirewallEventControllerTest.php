<?php

use App\Models\FirewallEvent;
use App\Models\FirewallRule;
use App\Models\User;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia;

beforeEach(fn () => $this->actingAs(User::factory()->admin()->create()));

it('names only the browser that was used, and leaves the words of tools alone', function (string $userAgent, string $device) {
    $attack = FirewallEvent::factory()->create(['user_agent' => $userAgent]);

    $this->get("/app/firewall-events/{$attack->id}")->assertInertia(fn (AssertableInertia $page) => $page->where('item.device', $device));
})->with([
    ['Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Safari/537.36', 'Chrome di Windows'],
    ['Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Safari/537.36 Edg/143.0.0.0', 'Edge di Windows'],
    ['Mozilla/5.0 (iPhone; CPU iPhone OS 18_5 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.5 Mobile/15E148 Safari/604.1', 'Safari di iPhone'],
    ['Mozilla/5.0 (Linux; Android 15) AppleWebKit/537.36 (KHTML, like Gecko) SamsungBrowser/28.0 Chrome/130.0.0.0 Mobile Safari/537.36', 'Samsung di Android'],
    ['curl/8.7.1', 'curl/8.7.1'],
    ['Mozilla/5.0 (compatible; Nmap Scripting Engine)', 'Mozilla/5.0 (compatible; Nmap Scripting Engine)'],
]);

it('looks up where the address of an attack is, once a day', function () {
    Http::fake(['ipwho.is/*' => Http::response(['success' => true, 'country_code' => 'US', 'region' => 'California', 'city' => 'San Jose', 'latitude' => 37.3, 'longitude' => -121.8, 'connection' => ['isp' => 'Google LLC']])]);
    $attack = FirewallEvent::factory()->create(['ip' => '8.8.8.8']);

    foreach ([1, 2] as $ignored) {
        $this->get("/app/firewall-events/{$attack->id}")->assertInertia(fn (AssertableInertia $page) => $page->missing('lookup')
            ->loadDeferredProps(fn (AssertableInertia $page) => $page->where('lookup.found.city', 'San Jose')->where('lookup.found.network', 'Google LLC')));
    }

    expect(Http::recorded(fn (Request $request): bool => str_contains($request->url(), 'ipwho.is')))->toHaveCount(1);
});

it('shows the page without a place when nothing is known', function (string $ip) {
    Http::fake(['ipwho.is/*' => Http::response(status: 500)]);
    $attack = FirewallEvent::factory()->create(['ip' => $ip]);

    $this->get("/app/firewall-events/{$attack->id}")->assertInertia(fn (AssertableInertia $page) => $page
        ->loadDeferredProps(fn (AssertableInertia $page) => $page->where('lookup.found', null)));
})->with(['8.8.8.8', '192.168.1.5']);

it('looks up where a listed address is, and a range by its first address', function (string $ip) {
    Http::fake(['ipwho.is/8.8.8.0' => Http::response(['success' => true, 'country_code' => 'US', 'city' => 'San Jose', 'latitude' => 37.3, 'longitude' => -121.8])]);
    $rule = FirewallRule::factory()->create(['ip' => $ip]);

    $this->get("/app/firewall-rules/{$rule->id}")->assertInertia(fn (AssertableInertia $page) => $page->where('item.ip', $ip)->missing('lookup')
        ->loadDeferredProps(fn (AssertableInertia $page) => $page->where('lookup.found.city', 'San Jose')));
})->with(['8.8.8.0', '8.8.8.0/24']);

it('shows where a listed address attacked from', function () {
    Http::fake(['ipwho.is/*' => Http::response(status: 500)]);
    FirewallEvent::factory()->create(['ip' => '203.0.113.7', 'city' => 'Yogyakarta', 'latitude' => -7.8]);
    $rule = FirewallRule::factory()->create(['ip' => '203.0.113.7']);

    $this->get("/app/firewall-rules/{$rule->id}")->assertInertia(fn (AssertableInertia $page) => $page->where('seen.city', 'Yogyakarta'));
});

it('maps the attacks above the list, and names those of one place when asked', function () {
    FirewallEvent::factory(2)->create(['ip' => '203.0.113.7', 'country' => 'ID', 'region' => 'Jakarta', 'city' => 'Jakarta', 'latitude' => -6.2114, 'longitude' => 106.8446]);

    $this->get('/app/firewall-events?latitude=-6.2114&longitude=106.8446')->assertInertia(fn (AssertableInertia $page) => $page
        ->has('places', 1)->where('places.0.total', 2)->missing('attackers')
        ->reloadOnly('attackers', fn (AssertableInertia $page) => $page->has('attackers', 2)->where('attackers.0.ip', '203.0.113.7')));
});
