<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\DashboardService;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request, #[CurrentUser] User $user, DashboardService $dashboard): Response
    {
        $days = in_array($request->integer('days'), DashboardService::RANGES, true) ? $request->integer('days') : 14;

        return Inertia::render('Dashboard', [
            'days' => $days,
            'ranges' => DashboardService::RANGES,
            'metrics' => $dashboard->metrics($user, $days),
            'orders' => $user->can('order.view') ? $dashboard->latestOrders() : null,
            'messages' => $user->can('contact-message.view') ? $dashboard->latestMessages() : null,
            'attacks' => $user->can('firewall-event.view') ? $dashboard->attackReasons($days) : null,
            'places' => $user->can('firewall-event.view') ? $dashboard->attackPlaces($days) : null,
            // Only when a place on the map is opened.
            'attackers' => Inertia::optional(fn (): array => $user->can('firewall-event.view')
                ? $dashboard->attacksFrom($request->float('latitude'), $request->float('longitude'), $days)
                : []),
            'blocked' => $user->can('firewall-rule.view') ? $dashboard->blockedCountries() : null,
        ]);
    }
}
