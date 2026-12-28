<?php

namespace App\Http\Controllers;

use App\Http\Requests\TwoFactorLoginRequest;
use App\Services\ActivityService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The second step of signing in. Until it succeeds the visitor is still a guest.
 */
class TwoFactorLoginController extends Controller
{
    public function create(TwoFactorLoginRequest $request): Response|RedirectResponse
    {
        return $request->pendingUser() ? Inertia::render('TwoFactorLogin') : to_route('login');
    }

    public function store(TwoFactorLoginRequest $request): RedirectResponse
    {
        $user = $request->pendingUser();

        if ($user === null) {
            return to_route('login')->withErrors(['form' => 'Waktunya habis. Masuk sekali lagi.']);
        }

        $request->authenticate($user);

        $remember = $request->session()->pull(TwoFactorLoginRequest::PENDING)['remember'];
        Auth::login($user, $remember);
        $request->session()->regenerate();
        ActivityService::record('login', $user);

        return redirect()->intended(route('admin.dashboard'));
    }
}
