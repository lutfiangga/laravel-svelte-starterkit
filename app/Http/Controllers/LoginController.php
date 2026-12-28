<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Http\Requests\TwoFactorLoginRequest;
use App\Services\ActivityService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class LoginController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('Login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $user = $request->authenticate();
        $request->session()->regenerate();

        if ($user->hasTwoFactor()) {
            TwoFactorLoginRequest::start($user, $request->boolean('remember'));

            return to_route('login.two-factor');
        }

        Auth::login($user, $request->boolean('remember'));
        ActivityService::record('login', $user);

        return redirect()->intended(route('admin.dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        // Makes the pages kept in the browser's history unreadable, so "back" shows nothing.
        Inertia::clearHistory();

        return to_route('login');
    }
}
