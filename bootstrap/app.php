<?php

use App\Http\Middleware\Firewall;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Global, because scanners mostly ask for addresses that have no route. Appended, so the real IP is known by then.
        $middleware->append([SecurityHeaders::class, Firewall::class]);

        // Only answer to APP_URL's domain and its subdomains, so a forged Host header cannot end up in links or emails.
        $middleware->trustHosts();

        // Changing a password signs that account out everywhere else.
        $middleware->authenticateSessions();
        $middleware->redirectUsersTo(fn (): string => route('admin.dashboard'));

        $middleware->web(append: [
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
            'throttle:forms',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->respond(function (Response $response, Throwable $exception, Request $request): Response {
            $status = $response->getStatusCode();

            return match (true) {
                $request->expectsJson() => $response,
                $status === 419 => back()->withErrors(['form' => 'Halaman sudah kedaluwarsa. Kirim ulang formulirnya.']),
                in_array($status, [403, 404], true), in_array($status, [500, 503], true) && ! config('app.debug') => Inertia::render('Error', ['status' => $status])->toResponse($request)->setStatusCode($status),
                default => $response,
            };
        });
    })->create();
