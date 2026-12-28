<?php

namespace App\Http\Controllers;

use App\Http\Requests\RegisterRequest;
use App\Models\Role;
use App\Services\ActivityService;
use App\Services\UserService;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Anyone may sign up. A new account gets the role marked for it in the "Peran" menu; without one it sees nothing.
 */
class RegisterController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('Register');
    }

    public function store(RegisterRequest $request, UserService $users): RedirectResponse
    {
        $user = $users->create([
            ...$request->payload(),
            'roles' => Role::query()->where('is_default', true)->pluck('name')->all(),
        ]);

        Auth::login($user);
        $request->session()->regenerate();
        ActivityService::record('login', $user);

        // Laravel answers this with the verification email. Last, so a mail server that is down does not cost the account.
        event(new Registered($user));

        return to_route('verification.notice');
    }
}
