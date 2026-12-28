<?php

use App\Models\Role;
use App\Models\User;
use Database\Seeders\AccessSeeder;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    Notification::fake();
    $this->input = ['name' => 'Rina', 'email' => 'rina@example.com', 'password' => 'Rahasia-123', 'password_confirmation' => 'Rahasia-123'];
});

it('creates an account without any access and asks to verify the email', function () {
    $this->get('/register')->assertOk();
    $this->post('/register', [...$this->input, 'roles' => ['admin'], 'email_verified_at' => now()])->assertRedirect('/verify-email');

    $user = User::sole();
    $this->assertAuthenticatedAs($user);
    expect($user->hasVerifiedEmail())->toBeFalse()
        ->and($user->getAllPermissions())->toBeEmpty()
        ->and($user->isAdmin())->toBeFalse();
    Notification::assertSentTo($user, VerifyEmail::class);
    $this->get('/app')->assertRedirect('/verify-email');
});

it('gives the role marked for new accounts, and only the last one marked', function () {
    $this->seed(AccessSeeder::class);
    $this->actingAs(User::factory()->admin()->create());
    $this->post('/app/roles', ['name' => 'Lama', 'is_default' => ['1']])->assertSessionHasNoErrors();
    $this->post('/app/roles', ['name' => 'Anggota', 'is_default' => ['1'], 'permissions' => ['product.view']])->assertSessionHasNoErrors();
    $this->post('/logout');

    $this->post('/register', $this->input);

    expect(User::firstWhere('email', 'rina@example.com')->getRoleNames()->all())->toBe(['Anggota']);
});

it('gives no role once the mark is taken off', function () {
    $this->seed(AccessSeeder::class);
    $role = Role::create(['name' => 'Anggota', 'is_default' => true]);
    $this->actingAs(User::factory()->admin()->create())->put("/app/roles/{$role->id}", ['name' => 'Anggota'])->assertSessionHasNoErrors();
    $this->post('/logout');

    $this->post('/register', $this->input);

    expect(User::firstWhere('email', 'rina@example.com')->getRoleNames())->toBeEmpty();
});

it('refuses bad input', function (array $change, string $field) {
    User::factory()->create(['email' => 'ada@example.com']);

    $this->post('/register', [...$this->input, ...$change])->assertSessionHasErrors($field);

    $this->assertGuest();
    expect(User::count())->toBe(1);
})->with([
    'email in use' => [['email' => 'ada@example.com'], 'email'],
    'different repeat' => [['password_confirmation' => 'lain'], 'password'],
    'filled in by a bot' => [['website' => 'https://spam.example'], 'website'],
]);
