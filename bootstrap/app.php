<?php

use App\Http\Middleware\Firewall;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Exceptions\InvalidSignatureException;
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

        // Only verification links are signed. An old one leads to the page that sends a new one.
        $exceptions->render(fn (InvalidSignatureException $exception): RedirectResponse => to_route('verification.notice')
            ->withErrors(['form' => 'Link ini sudah tidak berlaku. Kirim link baru.']));

        $exceptions->respond(function (Response $response, Throwable $exception, Request $request): Response {
            $status = $response->getStatusCode();

            $page = match (true) {
                $request->expectsJson() => $response,
                // Goes back to the form, so nothing that was typed is lost.
                $status === 419 && $request->headers->has('referer') => back()->withErrors(['form' => 'Halaman sudah kedaluwarsa. Kirim ulang formulirnya.']),
                $status >= 400 && ($status < 500 || ! config('app.debug')) => Inertia::render('Error', [
                    'status' => $status,
                    // An address without a route never reaches the middleware that shares it.
                    'name' => config('app.name'),
                ])->toResponse($request)->setStatusCode($status),
                default => $response,
            };
            $page->headers->add(array_intersect_key($response->headers->all(), ['retry-after' => true, 'allow' => true]));

            return $page;
        });
    })->create();
