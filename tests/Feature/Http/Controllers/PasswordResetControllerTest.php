<?php

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;

it('mails a link that opens the form and changes the password once', function () {
    Notification::fake();
    $user = User::factory()->create();
    $this->post('/forgot-password', ['email' => $user->email])->assertSessionHasNoErrors();

    $url = '';
    Notification::assertSentTo($user, function (ResetPassword $mail) use ($user, &$url): bool {
        $message = $mail->toMail($user);
        $url = $message->viewData['url'];

        return str_contains((string) $message->render(), 'Ganti kata sandi');
    });
    // The firewall reads the whole address, token and email included.
    $this->get($url)->assertOk();

    $token = basename((string) parse_url($url, PHP_URL_PATH));
    $input = ['token' => $token, 'email' => $user->email, 'password' => 'Kata-sandi-baru1', 'password_confirmation' => 'Kata-sandi-baru1'];
    $this->post('/reset-password', $input)->assertRedirect('/login');

    $this->assertGuest();
    expect(Hash::check('Kata-sandi-baru1', $user->refresh()->password))->toBeTrue();
    $this->post('/reset-password', $input)->assertSessionHasErrors('email');
});

it('answers the same for an unknown email and mails nobody', function () {
    Notification::fake();
    $user = User::factory()->create();
    $deleted = User::factory()->create();
    $deleted->delete();

    $answers = array_map(function (string $email): array {
        $response = $this->from('/forgot-password')->post('/forgot-password', ['email' => $email])->assertRedirect('/forgot-password')->assertSessionHasNoErrors();

        return [$response->getStatusCode(), session('inertia.flash_data')];
    }, [$user->email, 'tidak-ada@example.com', $deleted->email]);

    expect($answers[0][1])->not->toBeEmpty()
        ->and($answers[1])->toBe($answers[0])
        ->and($answers[2])->toBe($answers[0]);
    Notification::assertSentTimes(ResetPassword::class, 1);
});

it('refuses a wrong token, an expired token and the token of someone else', function (Closure $input) {
    $user = User::factory()->create();

    $this->post('/reset-password', [...$input($user), 'password' => 'Kata-sandi-baru1', 'password_confirmation' => 'Kata-sandi-baru1'])
        ->assertSessionHasErrors(['email' => 'Link ini sudah tidak berlaku. Minta link baru lewat Lupa kata sandi.']);

    expect(Hash::check('password', $user->refresh()->password))->toBeTrue();
})->with([
    'wrong' => [fn (User $user) => ['email' => $user->email, 'token' => 'salah']],
    'expired' => [function (User $user) {
        $token = Password::createToken($user);
        test()->travel(61)->minutes();

        return ['email' => $user->email, 'token' => $token];
    }],
    'someone else' => [fn (User $user) => ['email' => $user->email, 'token' => Password::createToken(User::factory()->create())]],
    'unknown email' => [fn (User $user) => ['email' => 'tidak-ada@example.com', 'token' => 'salah']],
]);
