<?php

use App\Models\User;
use Database\Seeders\AccessSeeder;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Notification;

function verificationUrl(User $user): string
{
    return (new VerifyEmail)->toMail($user)->viewData['url'];
}

it('opens the panel after the link in the email', function () {
    $user = User::factory()->unverified()->create();
    $this->actingAs($user)->get('/app')->assertRedirect('/verify-email');
    $this->get('/verify-email')->assertOk();

    $this->get(verificationUrl($user))->assertRedirect('/app');

    expect($user->refresh()->hasVerifiedEmail())->toBeTrue();
    $this->get('/app')->assertOk();
});

it('refuses the link of someone else', function () {
    $user = User::factory()->unverified()->create();

    $this->actingAs($user)->get(verificationUrl(User::factory()->unverified()->create()))->assertForbidden();

    expect($user->refresh()->hasVerifiedEmail())->toBeFalse();
});

it('leads an expired link to the page that sends a new one', function () {
    $user = User::factory()->unverified()->create();
    $url = verificationUrl($user);
    $this->travel(61)->minutes();

    $this->actingAs($user)->get($url)->assertRedirect('/verify-email')->assertSessionHasErrors('form');

    expect($user->refresh()->hasVerifiedEmail())->toBeFalse();
});

it('sends the link again', function () {
    Notification::fake();
    $user = User::factory()->unverified()->create();

    $this->actingAs($user)->post('/verify-email')->assertSessionHasNoErrors();

    Notification::assertSentTo($user, VerifyEmail::class);
});

it('asks again after changing your own email, and keeps the account page open to correct it', function () {
    Notification::fake();
    $user = User::factory()->create();

    $this->actingAs($user)->put('/app/account', ['name' => $user->name, 'email' => 'baru@example.com', 'current_password' => 'password'])->assertSessionHasNoErrors();

    expect($user->refresh()->hasVerifiedEmail())->toBeFalse();
    Notification::assertSentTo($user, VerifyEmail::class);
    $this->get('/app')->assertRedirect('/verify-email');
    $this->get('/app/account')->assertOk();
});

it('trusts an email that staff filled in, and one that did not change', function () {
    $this->seed(AccessSeeder::class);
    $admin = User::factory()->admin()->create();
    $this->actingAs($admin)->post('/app/users', ['name' => 'Rina', 'email' => 'rina@example.com', 'password' => 'rahasia-123']);
    $this->put('/app/account', ['name' => 'Nama Baru', 'email' => $admin->email])->assertSessionHasNoErrors();

    expect(User::firstWhere('email', 'rina@example.com')->hasVerifiedEmail())->toBeTrue()
        ->and($admin->refresh()->hasVerifiedEmail())->toBeTrue();
});

it('makes an admin who can open the panel right away', function () {
    $this->artisan('make:admin')
        ->expectsQuestion('Nama', 'Ada')
        ->expectsQuestion('Email', 'ada@example.com')
        ->expectsQuestion('Kata sandi', 'rahasia-123')
        ->assertSuccessful();

    $this->actingAs(User::firstWhere('email', 'ada@example.com'))->get('/app')->assertOk();
});

it('seeds a default admin who can open the panel right away', function () {
    $this->seed();

    $this->actingAs(User::firstWhere('email', 'test@example.com'))->get('/app')->assertOk();
});
