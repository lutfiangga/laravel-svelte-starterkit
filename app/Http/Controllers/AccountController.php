<?php

namespace App\Http\Controllers;

use App\Http\Requests\AccountRequest;
use App\Models\User;
use App\Services\TwoFactorService;
use App\Services\UserService;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AccountController extends Controller
{
    public function edit(Request $request, #[CurrentUser] User $user, TwoFactorService $twoFactor): Response
    {
        $secret = $user->hasTwoFactor() ? null : TwoFactorController::pendingSecret($request);
        $uri = $secret ? $twoFactor->uri($user, $secret) : null;

        return Inertia::render('Account', [
            'twoFactor' => [
                'enabled' => $user->hasTwoFactor(),
                'required' => config('auth.two_factor_required'),
                'codesLeft' => count($user->two_factor_codes ?? []),
                'setup' => $uri ? ['secret' => $secret, 'uri' => $uri, 'qr' => $twoFactor->qrCode($uri)] : null,
            ],
        ]);
    }

    public function update(AccountRequest $request, UserService $users): RedirectResponse
    {
        $user = $users->update($request->user(), $request->payload());

        if (! $user->wasChanged('email')) {
            return $this->success('Akunmu diperbarui.');
        }

        $user->sendEmailVerificationNotification();

        return $this->success('Akunmu diperbarui. Buka link yang kami kirim ke email barumu.');
    }
}
