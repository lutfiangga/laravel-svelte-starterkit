<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\IpUtils;
use Symfony\Component\HttpFoundation\Response;

/**
 * Behind Cloudflare every visitor seems to have one of its addresses, so IP rules never match and limits are shared.
 */
class CloudflareVisitor
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $visitor = $request->headers->get('CF-Connecting-IP');

        // Anyone can send this header, but only Cloudflare can send it from its own network.
        if (filter_var($visitor, FILTER_VALIDATE_IP) && IpUtils::checkIp((string) $request->ip(), config('firewall.cloudflare'))) {
            $request->server->set('REMOTE_ADDR', $visitor);
            $request->attributes->set('location', $this->location($request));
        }

        return $next($request);
    }

    /**
     * A guess from the IP address. All but the country need "Add visitor location headers" at Cloudflare.
     *
     * @return array<string, string|float|null>
     */
    private function location(Request $request): array
    {
        $text = fn (string $header): ?string => Str::limit(mb_scrub(trim((string) $request->headers->get($header))), 100, '') ?: null;
        $degrees = fn (string $header, int $limit): ?float => is_numeric($value = $request->headers->get($header)) && abs((float) $value) <= $limit ? (float) $value : null;
        $country = $text('CF-IPCountry');

        return [
            // XX is unknown and T1 is Tor.
            'country' => preg_match('/^[A-Z]{2}$/', (string) $country) && $country !== 'XX' ? $country : null,
            'region' => $text('CF-Region'),
            'city' => $text('CF-IPCity'),
            'latitude' => $degrees('CF-IPLatitude', 90),
            'longitude' => $degrees('CF-IPLongitude', 180),
        ];
    }
}
