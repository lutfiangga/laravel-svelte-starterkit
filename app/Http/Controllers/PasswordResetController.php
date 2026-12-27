<?php

namespace App\Http\Controllers;

use App\Http\Requests\ForgotPasswordRequest;
use App\Http\Requests\ResetPasswordRequest;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class PasswordResetController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('ForgotPassword');
    }

    /**
     * Sent after the answer, so neither the message nor the response time tells which emails have an account.
     */
    public function store(ForgotPasswordRequest $request): RedirectResponse
    {
        $credentials = $request->safe()->only(['email']);
        defer(fn () => Password::sendResetLink($credentials));

        return $this->success('Kalau email itu terdaftar, link-nya sedang dikirim. Cek juga folder spam.');
    }

    public function edit(Request $request, string $token): Response
    {
        return Inertia::render('ResetPassword', ['token' => $token, 'email' => $request->string('email')->toString()]);
    }

    /**
     * Ends at the login page, so two-step login still applies.
     */
    public function update(ResetPasswordRequest $request): RedirectResponse
    {
        $status = Password::reset($request->payload(), function (User $user, string $password): void {
            $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
            event(new PasswordReset($user));
        });

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['email' => 'Link ini sudah tidak berlaku. Minta link baru lewat Lupa kata sandi.']);
        }

        Inertia::flash('success', 'Kata sandi diganti. Masuk dengan yang baru.');

        return to_route('login');
    }
}
