<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

it('needs the current password to change the email or password', function (array $change) {
    $user = User::factory()->create();
    $input = ['name' => 'Baru', 'email' => $user->email, ...$change];

    $this->actingAs($user)->put('/app/account', $input)->assertSessionHasErrors('current_password');
    $this->put('/app/account', [...$input, 'current_password' => 'salah'])->assertSessionHasErrors('current_password');

    expect($user->refresh()->name)->not->toBe('Baru');
})->with([
    'email' => [['email' => 'baru@example.com']],
    'password' => [['password' => 'Kata-sandi-baru1', 'password_confirmation' => 'Kata-sandi-baru1']],
]);

it('stays signed in here after changing the password', function () {
    $user = User::factory()->create();
    $this->post('/login', ['email' => $user->email, 'password' => 'password']);
    $this->get('/app/account')->assertOk();

    $this->put('/app/account', ['name' => $user->name, 'email' => $user->email, 'password' => 'Kata-sandi-baru1', 'password_confirmation' => 'Kata-sandi-baru1', 'current_password' => 'password'])
        ->assertSessionHasNoErrors();

    expect(Hash::check('Kata-sandi-baru1', $user->refresh()->password))->toBeTrue();
    app('auth')->forgetGuards();
    $this->get('/app/account')->assertOk();
});

it('signs out a session that still uses the old password', function () {
    $user = User::factory()->create();
    $this->post('/login', ['email' => $user->email, 'password' => 'password']);
    $this->get('/app/account')->assertOk();

    User::find($user->id)->update(['password' => 'diganti-di-tempat-lain']);
    app('auth')->forgetGuards();

    $this->get('/app/account')->assertRedirect('/login');
});

it('stops a stolen session from guessing the password, whichever form it uses', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    foreach (range(1, 5) as $attempt) {
        $this->post('/app/account/two-factor', ['current_password' => 'salah']);
        $this->put('/app/account', ['name' => 'X', 'email' => 'x@example.com', 'current_password' => 'salah']);
    }

    $this->post('/app/account/two-factor', ['current_password' => 'password'])->assertSessionHasErrors('form');
});

it('answers malformed input with an error message instead of a crash', function () {
    $this->actingAs(User::factory()->admin()->create());

    $this->put('/app/account', ['name' => 'X', 'email' => 'x@example.com', 'current_password' => ['a']])->assertSessionHasErrors('current_password');
    $this->post('/app/firewall-rules', ['ip' => ['a'], 'action' => 'block', 'expires_at' => 1.0e30])->assertSessionHasErrors(['ip', 'expires_at']);
    $this->get('/app/system-logs?search[]=a&page=99999999999999999999')->assertOk();
});
