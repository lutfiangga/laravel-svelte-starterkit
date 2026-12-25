<?php

use App\Models\User;
use App\Services\CaptchaService;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->credentials = ['email' => $this->user->email, 'password' => 'password'];
});

function useCaptchaKeys(): void
{
    config(['captcha.site_key' => 'site-key', 'captcha.secret_key' => 'secret-key']);
}

it('asks for nothing while the keys are empty', function () {
    $this->get('/login')->assertInertia(fn (AssertableInertia $page) => $page->where('captcha', null));

    Http::fake();
    $this->post('/login', $this->credentials)->assertRedirect('/app');

    Http::assertNothingSent();
});

it('signs in only after the provider confirms the token', function (string $driver, string $host) {
    useCaptchaKeys();
    config(['captcha.driver' => $driver]);
    Http::fake(["{$host}/*" => Http::sequence()->push(['success' => false])->push(['success' => true])]);

    $this->post('/login', $this->credentials)->assertSessionHasErrors('captcha');
    Http::assertNothingSent();
    $this->post('/login', [...$this->credentials, 'captcha' => 'palsu'])->assertSessionHasErrors('captcha');
    $this->assertGuest();

    $this->post('/login', [...$this->credentials, 'captcha' => 'asli'])->assertRedirect('/app');
    Http::assertSent(fn ($request) => $request['secret'] === 'secret-key' && $request['response'] === 'asli');
})->with([['turnstile', 'challenges.cloudflare.com'], ['recaptcha', 'www.google.com']]);

it('refuses when the provider cannot be reached', function () {
    useCaptchaKeys();
    Http::fake(['*' => Http::failedConnection()]);

    $this->post('/login', [...$this->credentials, 'captcha' => 'token'])->assertSessionHasErrors('captcha');
});

it('never sends the secret key to the browser', function () {
    useCaptchaKeys();

    $this->get('/login')->assertSee('site-key')->assertDontSee('secret-key');
});

it('refuses to run with only one of the two keys', function () {
    config(['captcha.site_key' => 'site-key', 'captcha.secret_key' => '']);

    app(CaptchaService::class)->isEnabled();
})->throws(LogicException::class);
