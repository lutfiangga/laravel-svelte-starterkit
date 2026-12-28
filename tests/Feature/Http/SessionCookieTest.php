<?php

it('ties the session cookie to this host, but only where the browser accepts that', function (array $env, bool $tied) {
    // Directly, because Laravel's own way never replaces a value that .env already gave.
    $before = $_SERVER;

    try {
        $_SERVER = [...$_SERVER, ...$env];
        $cookie = (require config_path('session.php'))['cookie'];
    } finally {
        $_SERVER = $before;
    }

    expect(str_starts_with($cookie, '__Host-'))->toBe($tied);
})->with([
    'https' => [['SESSION_SECURE_COOKIE' => 'true', 'SESSION_DOMAIN' => 'null', 'SESSION_PATH' => '/'], true],
    'http' => [['SESSION_SECURE_COOKIE' => 'false', 'SESSION_DOMAIN' => 'null', 'SESSION_PATH' => '/'], false],
    'shared with subdomains' => [['SESSION_SECURE_COOKIE' => 'true', 'SESSION_DOMAIN' => '.contoh.id', 'SESSION_PATH' => '/'], false],
    'another path' => [['SESSION_SECURE_COOKIE' => 'true', 'SESSION_DOMAIN' => 'null', 'SESSION_PATH' => '/panel'], false],
]);
