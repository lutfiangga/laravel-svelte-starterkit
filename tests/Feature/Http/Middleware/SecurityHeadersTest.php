<?php

use App\Models\User;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Vite;

it('sends security headers and a content security policy when assets are built', function () {
    Vite::useHotFile(storage_path('framework/testing/no-hot-file'));
    Route::middleware('web')->get('/probe', fn () => 'ok');

    $response = $this->get('/probe')
        ->assertHeader('X-Frame-Options', 'DENY')
        ->assertHeader('X-Content-Type-Options', 'nosniff');

    expect($response->headers->get('Content-Security-Policy'))->toContain("script-src 'self' 'nonce-");
});

it('also protects pages without a route and refusals by the firewall', function (string $uri, int $status) {
    Vite::useHotFile(storage_path('framework/testing/no-hot-file'));

    $response = $this->get($uri)->assertStatus($status)->assertHeader('X-Frame-Options', 'DENY');

    expect($response->headers->get('Content-Security-Policy'))->toContain("frame-ancestors 'none'");
})->with([['/tidak-ada', 404], ['/.env', 403]]);

it('keeps pages of signed-in users out of the browser cache', function () {
    Route::middleware('web')->get('/probe', fn () => 'ok');

    $this->actingAs(User::factory()->create())->get('/probe')->assertHeader('Cache-Control', 'no-store, private');
});
