<?php

namespace App\Http\Middleware;

use App\Services\CaptchaService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public function __construct(private CaptchaService $captcha) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $nonce = Vite::useCspNonce();
        $response = $next($request);

        // PHP adds its exact version by itself; .htaccess cannot remove it on every kind of hosting.
        header_remove('X-Powered-By');

        $response->headers->add([
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'DENY',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Cross-Origin-Opener-Policy' => 'same-origin',
            'Permissions-Policy' => 'camera=(), microphone=(), geolocation=()',
        ]);

        // On a shared computer, the back button must not show data after someone signs out.
        // Uploaded files carry an ETag and are checked again on every use instead; see Controller::downloadFile().
        if ($request->user() && ! $response->headers->has('ETag')) {
            $response->headers->set('Cache-Control', 'no-store, private');
        }

        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000');
        }

        // The Vite dev server loads from another origin and injects inline styles, so CSP applies to built assets only.
        if (! Vite::isRunningHot()) {
            $captcha = $this->captcha->origins();

            $response->headers->set('Content-Security-Policy', implode('; ', [
                "default-src 'self'",
                trim("script-src 'self' 'nonce-{$nonce}' {$captcha}"),
                trim("frame-src 'self' {$captcha}"),
                trim("connect-src 'self' https://tiles.openfreemap.org {$captcha}"),
                "style-src 'self' 'nonce-{$nonce}'",
                "img-src 'self' data: blob:",
                "object-src 'none'",
                "base-uri 'self'",
                "form-action 'self'",
                "frame-ancestors 'none'",
            ]));
        }

        return $response;
    }
}
