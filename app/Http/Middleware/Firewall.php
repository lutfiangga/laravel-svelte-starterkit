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
            abort(429, headers: ['Retry-After' => '60']);
        }

        if ($this->firewall->refuses($request)) {
            // Someone blocked by mistake has to know whom to ask, and which IP to mention.
            $request->attributes->set('blocked_ip', $this->firewall->blockedAddress($request));

            abort(403);
        }

        return $next($request);
    }
}
