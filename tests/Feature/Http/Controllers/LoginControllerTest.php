<?php

use App\Models\FirewallEvent;
use App\Models\User;
use App\Services\ActivityService;
use Illuminate\Support\Facades\RateLimiter;

it('signs in with the right password and starts a new session', function () {
    $user = User::factory()->create();
    $this->get('/login')->assertOk();
    $sessionId = session()->getId();

    $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/app');

    $this->assertAuthenticatedAs($user);
    expect(session()->getId())->not->toBe($sessionId)
        ->and(app(ActivityService::class)->entries()->sole()['action'])->toBe('login');
});

it('gives the same answer for a wrong password and an unknown email', function (string $email) {
    User::factory()->create(['email' => 'ada@example.com']);

    $this->post('/login', ['email' => $email, 'password' => 'salah'])
        ->assertSessionHasErrors(['email' => 'Email atau kata sandi salah.']);

    $this->assertGuest();
})->with(['ada@example.com', 'tidak-ada@example.com']);

it('locks the account form after five failures, even for the right password', function () {
    $user = User::factory()->create();

    for ($attempt = 0; $attempt < 5; $attempt++) {
        $this->post('/login', ['email' => $user->email, 'password' => 'salah']);
    }

    $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
    $this->assertGuest();
    expect(FirewallEvent::sole()->reason)->toBe('Percobaan masuk berulang');
});

it('refuses a deleted user', function () {
    $user = User::factory()->create();
    $user->delete();

    $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
});

it('signs out', function () {
    $this->actingAs(User::factory()->create())->post('/logout')->assertRedirect('/login');

    $this->assertGuest();
});

it('sends guests to the login page and keeps the panel closed', function (string $uri) {
    $this->get($uri)->assertRedirect('/login');
})->with(['/app', '/app/users', '/app/account', '/app/system-logs', '/app/firewall-rules', '/app/waf-rules', '/app/products/export']);

it('stops guessing across many accounts or many addresses', function (string $key, int $failures) {
    $user = User::factory()->create(['email' => 'ada@example.com']);

    for ($attempt = 0; $attempt < $failures; $attempt++) {
        RateLimiter::hit($key, 900);
    }

    $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
    $this->assertGuest();
})->with([
    'one address, many accounts' => ['login-ip:127.0.0.1', 30],
    'many addresses, one account' => ['login-email:ada@example.com', 100],
]);

it('counts a failed attempt for the address and the account', function () {
    $this->post('/login', ['email' => 'ada@example.com', 'password' => 'salah']);

    expect(RateLimiter::attempts('login-ip:127.0.0.1'))->toBe(1)
        ->and(RateLimiter::attempts('login-email:ada@example.com'))->toBe(1);
});

it('remembers a device for 30 days, not longer', function () {
    $user = User::factory()->create();

    $cookie = $this->post('/login', ['email' => $user->email, 'password' => 'password', 'remember' => '1'])
        ->getCookie(auth()->guard('web')->getRecallerName());

    expect($cookie->getExpiresTime())->toEqualWithDelta(now()->addDays(30)->getTimestamp(), 60);
});
