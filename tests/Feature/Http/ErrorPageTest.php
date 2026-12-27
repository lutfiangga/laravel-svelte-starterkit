<?php

use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia;

it('shows every error on our own page', function (string $method, string $uri, int $status) {
    config(['app.debug' => false]);
    Route::get('/uji-error/{status}', fn (int $status) => abort($status));

    $this->call($method, $uri)
        ->assertStatus($status)
        ->assertInertia(fn (AssertableInertia $page) => $page
            ->component('Error')
            ->where('status', $status)
            ->where('name', config('app.name')));
})->with([
    'no such address' => ['GET', '/tidak-ada', 404],
    'wrong method' => ['POST', '/uji-error/1', 405],
    'refused by the firewall' => ['GET', '/.env', 403],
    'expired form without a page to go back to' => ['GET', '/uji-error/419', 419],
    'any other error' => ['GET', '/uji-error/418', 418],
    'forbidden' => ['GET', '/uji-error/403', 403],
    'file too large' => ['GET', '/uji-error/413', 413],
    'too many requests' => ['GET', '/uji-error/429', 429],
    'server error' => ['GET', '/uji-error/500', 500],
    'maintenance' => ['GET', '/uji-error/503', 503],
]);

it('leaves server errors to the debug page while developing', function () {
    config(['app.debug' => true]);
    Route::get('/uji-error', fn () => throw new RuntimeException('uji'));

    $this->get('/uji-error')->assertStatus(500)->assertSee('RuntimeException');
});

it('sends an expired form back to its page', function () {
    Route::post('/uji-error', fn () => abort(419))->middleware('web');

    $this->from('/login')->post('/uji-error')->assertRedirect('/login')->assertSessionHasErrors('form');
});

it('tells a flooding visitor when to come back', function () {
    config(['firewall.max_requests_per_minute' => 1]);

    $this->get('/')->assertOk();
    $this->get('/')->assertStatus(429)->assertHeader('Retry-After', '60');
});

it('has the words that the offline page changes', function () {
    preg_match_all("/^        '(.+?)':/m", (string) file_get_contents(public_path('sw.js')), $words);

    expect($words[1])->toHaveCount(3)
        ->and(file_get_contents(public_path('error.html')))->toContain(...$words[1]);
});

it('can be installed: every icon in the manifest exists in the size it promises', function () {
    $manifest = json_decode((string) file_get_contents(public_path('manifest.webmanifest')), true, flags: JSON_THROW_ON_ERROR);

    foreach ($manifest['icons'] as $icon) {
        [$width, $height] = (array) getimagesize(public_path($icon['src']));
        expect("{$width}x{$height}")->toBe($icon['sizes']);
    }

    expect(array_column($manifest['icons'], 'sizes'))->toContain('192x192', '512x512');
});
