<?php

use App\Models\FirewallEvent;
use App\Models\FirewallRule;
use App\Models\User;

function visitFrom(string $uri, string $ip = '198.51.100.7')
{
    return test()->call('GET', $uri, server: ['REMOTE_ADDR' => $ip]);
}

it('refuses and records suspicious addresses, also when they have no route', function (string $uri, string $reason) {
    visitFrom($uri)->assertForbidden();

    expect(FirewallEvent::sole()->reason)->toBe($reason);
})->with([
    ['/.env', 'Mencari file rahasia'],
    ['/wp-login.php', 'Mencari celah aplikasi lain'],
    ['/?file=..%2f..%2fetc%2fpasswd', 'Keluar dari folder'],
    ['/?file=%252e%252e%252fetc', 'Keluar dari folder'],
    ['/?id=1%27%20or%201=1', 'SQL injection'],
    ['/?id=1+union+all+select+1', 'SQL injection'],
    ['/?q=%3Cscript%3Ealert(1)', 'Script injection'],
]);

it('lets ordinary addresses through', function (string $uri) {
    visitFrom($uri)->assertOk();

    expect(FirewallEvent::count())->toBe(0);
})->with(['/', '/kontak?dari=google', "/kontak?q=Jum'at+atau+Sabtu", '/kontak?q=select+kopi+dan+teh', '/login']);

it('blocks an IP for a while after repeated attempts', function () {
    for ($attempt = 0; $attempt < 10; $attempt++) {
        visitFrom('/.env');
    }

    visitFrom('/')->assertForbidden();
    visitFrom('/', '198.51.100.8')->assertOk();

    $this->travel(61)->minutes();
    visitFrom('/')->assertOk();
});

it('blocks a range but lets an allowed address in it through', function () {
    FirewallRule::factory()->create(['ip' => '198.51.100.0/24', 'expires_at' => null]);
    visitFrom('/')->assertForbidden();

    FirewallRule::factory()->create(['ip' => '198.51.100.7', 'action' => 'allow', 'expires_at' => null]);
    visitFrom('/')->assertOk();
    visitFrom('/', '198.51.100.8')->assertForbidden();

    $this->artisan('firewall:unblock', ['ip' => '198.51.100.8'])->assertSuccessful();
    visitFrom('/', '198.51.100.8')->assertOk();
});

it('does not trust a forwarded address from an unknown proxy', function () {
    FirewallRule::factory()->create(['ip' => '198.51.100.7', 'expires_at' => null]);

    test()->call('GET', '/', server: ['REMOTE_ADDR' => '198.51.100.7', 'HTTP_X_FORWARDED_FOR' => '8.8.8.8'])->assertForbidden();
});

it('refuses rules that are malformed, too wide or lock you out', function (string $ip) {
    $this->actingAs(User::factory()->admin()->create())
        ->post('/app/firewall-rules', ['ip' => $ip, 'action' => 'block'])->assertSessionHasErrors('ip');
})->with(['bukan-ip', '0.0.0.0/0', '203.0.113.0/', '127.0.0.1', '127.0.0.0/16']);

it('slows a flooding IP down, then blocks it, without touching others', function () {
    config(['firewall.max_requests_per_minute' => 3]);

    foreach ([200, 200, 200, 429, 429, 429, 429] as $status) {
        visitFrom('/')->assertStatus($status);
    }

    expect(FirewallRule::sole()->reason)->toBe('Otomatis: Membanjiri server');
    visitFrom('/', '198.51.100.8')->assertOk();

    $this->travel(2)->minutes();
    visitFrom('/')->assertForbidden();
});

it('counts and blocks a whole IPv6 network as one visitor', function () {
    for ($attempt = 1; $attempt <= 10; $attempt++) {
        visitFrom('/.env', "2001:db8:1:2::{$attempt}");
    }

    expect(FirewallRule::sole()->ip)->toBe('2001:db8:1:2::/64');
    visitFrom('/', '2001:db8:1:2::ffff')->assertForbidden();
    visitFrom('/', '2001:db8:1:3::1')->assertOk();
});

it('never blocks the server itself, over IPv6 either', function () {
    for ($attempt = 1; $attempt <= 10; $attempt++) {
        visitFrom('/.env', '::1');
    }

    expect(FirewallRule::count())->toBe(0);
});
