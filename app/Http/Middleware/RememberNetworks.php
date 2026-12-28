<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\Response;

/**
 * Most devices have an IPv4 and an IPv6 address and switch between them, so blocking one would only move them to the
 * other. The browser carries the last one of each kind, for the firewall to check both.
 *
 * shortcut: only knows addresses this browser has used here, and clearing cookies forgets them. Someone determined
 * needs both addresses in the IP rules.
 */
class RememberNetworks
{
    public const string COOKIE = 'networks';

    private const int DAYS = 30;

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $ip = (string) $request->ip();
        $known = $this->known($request);
        $networks = [...$known, filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) ? 'v4' : 'v6' => $ip];
        $request->attributes->set('networks', array_values($networks));

        $response = $next($request);

        if ($networks !== $known) {
            $response->headers->setCookie(Cookie::create(self::COOKIE, Crypt::encryptString((string) json_encode($networks)), now()->addDays(self::DAYS))
                ->withSecure($request->isSecure()));
        }

        return $response;
    }

    /**
     * @return array<string, string>
     */
    private function known(Request $request): array
    {
        try {
            $networks = json_decode(Crypt::decryptString((string) $request->cookies->get(self::COOKIE)), true);
        } catch (DecryptException) {
            return [];
        }

        return is_array($networks) ? array_filter($networks, fn (mixed $ip): bool => filter_var($ip, FILTER_VALIDATE_IP) !== false) : [];
    }
}
