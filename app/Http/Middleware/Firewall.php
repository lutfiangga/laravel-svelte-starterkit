<?php

namespace App\Http\Middleware;

use App\Services\FirewallService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class Firewall
{
    public function __construct(private FirewallService $firewall) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! config('firewall.enabled')) {
            return $next($request);
        }

        if ($this->firewall->isFlooding($request)) {
            return response('Terlalu banyak permintaan. Coba lagi satu menit lagi.', 429, ['Content-Type' => 'text/plain; charset=UTF-8', 'Retry-After' => '60']);
        }

        if ($this->firewall->refuses($request)) {
            // Plain on purpose: attackers get nothing to learn from and it costs almost nothing to send.
            return response('Permintaan ditolak.', 403, ['Content-Type' => 'text/plain; charset=UTF-8']);
        }

        return $next($request);
    }
}
