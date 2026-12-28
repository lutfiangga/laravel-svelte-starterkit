<?php

use App\Http\Middleware\HandleInertiaRequests;
use App\Models\FirewallEvent;
use App\Models\FirewallRule;
use App\Models\User;
use App\Models\WafRule;
use App\Services\FirewallService;
use Illuminate\Support\Facades\Auth;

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
})->with(['/', '/login?dari=google', "/login?q=Jum'at+atau+Sabtu", '/login?q=select+kopi+dan+teh', '/login']);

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

it('counts an IPv6 network as one visitor, but blocks only the exact address', function () {
    config(['firewall.max_requests_per_minute' => 2]);

    foreach ([1 => 200, 2 => 200, 3 => 429, 4 => 429] as $address => $status) {
        visitFrom('/', "2001:db8:1:2::{$address}")->assertStatus($status);
    }

    expect(FirewallRule::sole()->ip)->toBe('2001:db8:1:2::4');

    $this->travel(2)->minutes();
    visitFrom('/', '2001:db8:1:2::4')->assertForbidden();
    visitFrom('/', '2001:db8:1:2::3')->assertOk();
});

it('never blocks the server itself, over IPv6 either', function () {
    for ($attempt = 1; $attempt <= 10; $attempt++) {
        visitFrom('/.env', '::1');
    }

    expect(FirewallRule::count())->toBe(0);
});

it('knows who is behind Cloudflare, but believes only Cloudflare', function () {
    $visit = fn (string $from, string $visitor) => test()->call('GET', '/', server: ['REMOTE_ADDR' => $from, 'HTTP_CF_CONNECTING_IP' => $visitor]);
    FirewallRule::factory()->create(['ip' => '198.51.100.7', 'expires_at' => null]);

    $visit('172.68.1.1', '198.51.100.7')->assertForbidden();
    $visit('2606:4700::1', '198.51.100.7')->assertForbidden();
    $visit('172.68.1.1', '198.51.100.8')->assertOk();
    $visit('172.68.1.1', 'ngawur')->assertOk();
    $visit('198.51.100.7', '8.8.8.8')->assertForbidden();
});

it('blocks exactly the IPv6 address of a rule, from the moment it is saved', function () {
    $admin = User::factory()->admin()->create();
    visitFrom('/', '2001:db8:1:2::9')->assertOk();

    $this->actingAs($admin)->get('/app/firewall-rules/create')->assertInertia(fn ($page) => $page->where('yours', '127.0.0.1'));
    $this->post('/app/firewall-rules', ['ip' => '2001:db8:1:2::9', 'action' => 'block'])->assertSessionHasNoErrors();
    visitFrom('/', '2001:db8:1:2::9')->assertForbidden();
    visitFrom('/', '2001:db8:1:2::8')->assertOk();

    $this->artisan('firewall:unblock', ['ip' => '2001:db8:1:2::9'])->assertSuccessful();
    visitFrom('/', '2001:db8:1:2::9')->assertOk();
});

it('treats the IP the way the WAF rule says, by its real address', function (string $action, int $next, int $later) {
    WafRule::query()->update(['action' => $action]);
    $visit = fn (string $uri) => test()->call('GET', $uri, server: ['REMOTE_ADDR' => '172.68.1.1', 'HTTP_CF_CONNECTING_IP' => '198.51.100.7']);

    $visit('/.env')->assertForbidden();
    $visit('/')->assertStatus($next);
    expect(FirewallEvent::sole()->ip)->toBe('198.51.100.7')
        ->and(FirewallRule::pluck('ip')->all())->toBe($action === 'refuse' ? [] : ['198.51.100.7']);
    test()->call('GET', '/', server: ['REMOTE_ADDR' => '172.68.1.1', 'HTTP_CF_CONNECTING_IP' => '198.51.100.8'])->assertOk();

    $this->travel(61)->minutes();
    $visit('/')->assertStatus($later);
    $visit('/.env')->assertForbidden();
    expect(FirewallRule::count())->toBe($action === 'refuse' ? 0 : 1);
})->with([['block', 403, 200], ['ban', 403, 403], ['refuse', 200, 200]]);

it('never blocks an allowed IP by itself', function () {
    FirewallRule::factory()->create(['ip' => '198.51.100.7', 'action' => 'allow', 'expires_at' => null]);

    visitFrom('/.env');
    visitFrom('/')->assertOk();
    expect(FirewallRule::count())->toBe(1);
});

it('tells a blocked visitor which IP to mention, and others nothing about it', function () {
    $blockedIp = fn (string $uri) => visitFrom($uri)->assertForbidden()->inertiaProps('blockedIp');

    WafRule::query()->update(['action' => 'refuse']);
    expect($blockedIp('/.env'))->toBeNull();

    WafRule::query()->update(['action' => 'block']);
    app(FirewallService::class)->forgetRules();
    expect($blockedIp('/.env'))->toBe('198.51.100.7')
        ->and($blockedIp('/login'))->toBe('198.51.100.7');
});

it('throws out someone who is already signed in, on a full visit and on a click in the panel', function (array $headers) {
    $this->actingAs(User::factory()->admin()->create());
    $visit = fn () => test()->call('GET', '/app', server: ['REMOTE_ADDR' => '172.68.1.1', 'HTTP_CF_CONNECTING_IP' => '198.51.100.7', ...$headers]);
    $visit()->assertOk();

    $this->post('/app/firewall-rules', ['ip' => '198.51.100.7', 'action' => 'block'])->assertSessionHasNoErrors();

    $visit()->assertForbidden()
        ->assertSee('"blockedIp":"198.51.100.7"', false)
        ->assertCookieExpired(config('session.cookie'))
        ->assertCookieExpired(Auth::guard('web')->getRecallerName());
})->with([
    'visit' => [[]],
    'click' => [fn () => ['HTTP_X_INERTIA' => 'true', 'HTTP_X_INERTIA_VERSION' => (string) app(HandleInertiaRequests::class)->version(request())]],
]);

it('shows a blocked visitor our page with the cookies of production', function (bool $secure) {
    config(['app.debug' => false, 'session.cookie' => '__Host-uji', 'session.secure' => $secure]);
    FirewallRule::factory()->create(['ip' => '198.51.100.7', 'expires_at' => null]);

    $response = visitFrom('/login')->assertForbidden();

    // Not secure is a setting that breaks our page: then the plain one takes over.
    $secure
        ? $response->assertCookieExpired('__Host-uji')->assertSee('"blockedIp":"198.51.100.7"', false)
        : $response->assertSee('Halaman ini tidak bisa dibuka')->assertSee('<style nonce="', false);
})->with(['works' => true, 'fails' => false]);

it('needs only one of the two addresses of a browser to block it', function (string $blocked, string $other) {
    $visit = fn (string $ip, array $cookies = []) => test()->call('GET', '/', [], $cookies, server: ['REMOTE_ADDR' => $ip]);
    $cookie = fn ($response): array => ['networks' => $response->getCookie('networks', false)->getValue()];

    $both = $cookie($visit($other, $cookie($visit($blocked)->assertOk())));
    FirewallRule::factory()->create(['ip' => $blocked, 'expires_at' => null]);

    expect($visit($other, $both)->assertForbidden()->inertiaProps('blockedIp'))->toBe($blocked);
    $visit($other)->assertOk();
    $visit($other, ['networks' => 'palsu'])->assertOk();

    // Also when the browser first shows up with the blocked address, and only then moves to the other one.
    $visit($other, $cookie($visit($blocked)->assertForbidden()))->assertForbidden();

    FirewallRule::factory()->create(['ip' => $other, 'action' => 'allow', 'expires_at' => null]);
    $visit($other, $both)->assertOk();
})->with([['198.51.100.7', '2001:db8:1:2::7'], ['2001:db8:1:2::7', '198.51.100.7']]);

it('writes down where an attack came from, but only when Cloudflare says so', function () {
    $attack = fn (string $from, array $headers) => test()->call('GET', '/.env', server: ['REMOTE_ADDR' => $from, 'HTTP_CF_CONNECTING_IP' => '198.51.100.7', ...$headers])->assertForbidden();
    $location = fn (): array => FirewallEvent::query()->latest('id')->firstOrFail()->only(['country', 'region', 'city', 'latitude', 'longitude']);
    $headers = ['HTTP_CF_IPCOUNTRY' => 'ID', 'HTTP_CF_REGION' => 'Yogyakarta', 'HTTP_CF_IPCITY' => 'Sleman', 'HTTP_CF_IPLATITUDE' => '-7.71560', 'HTTP_CF_IPLONGITUDE' => '110.35560'];
    $unknown = ['country' => null, 'region' => null, 'city' => null, 'latitude' => null, 'longitude' => null];

    WafRule::query()->update(['action' => 'refuse']);

    $attack('172.68.1.1', $headers);
    expect($location())->toBe(['country' => 'ID', 'region' => 'Yogyakarta', 'city' => 'Sleman', 'latitude' => -7.7156, 'longitude' => 110.3556]);

    $this->travel(1)->seconds();
    $attack('172.68.1.1', ['HTTP_CF_IPCOUNTRY' => 'XX', 'HTTP_CF_IPLATITUDE' => '900', 'HTTP_CF_IPLONGITUDE' => 'x']);
    expect($location())->toBe($unknown);

    $this->travel(1)->seconds();
    $attack('198.51.100.9', $headers);
    expect($location())->toBe($unknown);
});
