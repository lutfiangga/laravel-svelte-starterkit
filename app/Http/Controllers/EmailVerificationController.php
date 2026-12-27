<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class EmailVerificationController extends Controller
{
    public function create(#[CurrentUser] User $user): Response|RedirectResponse
    {
        return $user->hasVerifiedEmail() ? to_route('admin.dashboard') : Inertia::render('VerifyEmail');
    }

    public function store(#[CurrentUser] User $user): RedirectResponse
    {
        if ($user->hasVerifiedEmail()) {
            return to_route('admin.dashboard');
        }

        $user->sendEmailVerificationNotification();

        return $this->success('Link baru sudah dikirim.');
    }

    public function update(EmailVerificationRequest $request): RedirectResponse
    {
        $request->fulfill();
        Inertia::flash('success', 'Email kamu sudah terverifikasi.');

        return redirect()->intended(route('admin.dashboard'));
    }
}
