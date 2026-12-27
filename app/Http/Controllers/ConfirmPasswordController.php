<?php

namespace App\Http\Controllers;

use App\Http\Requests\ConfirmPasswordRequest;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Asked for by routes with the "password.confirm" middleware, then not again for config('auth.password_timeout').
 */
class ConfirmPasswordController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('ConfirmPassword');
    }

    public function store(ConfirmPasswordRequest $request): RedirectResponse
    {
        $request->session()->passwordConfirmed();

        return redirect()->intended(route('admin.dashboard'));
    }
}
