<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireTwoFactor
{
    /**
     * With TWO_FACTOR_REQUIRED=true, only the account page opens until two-step login is set up.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! config('auth.two_factor_required') || $request->user()?->hasTwoFactor() || $request->routeIs('admin.account.*')) {
            return $next($request);
        }

        abort_if($request->expectsJson(), 403);

        return to_route('admin.account.edit');
    }
}
