<?php

use App\Models\Role;
use App\Models\User;
use Database\Seeders\AccessSeeder;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia;

beforeEach(function () {
    $this->seed(AccessSeeder::class);
    Role::findOrCreate('Staf')->givePermissionTo(['user.view', 'user.create', 'user.update', 'user.delete']);
    Role::findOrCreate('Bos')->givePermissionTo(['user.view', 'order.view']);
});

it('lets an admin add a user with a role', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->post('/app/users', ['name' => 'Rina', 'email' => 'rina@example.com', 'password' => 'rahasia-123', 'roles' => ['Bos']])
        ->assertRedirect('/app/users');

    $user = User::firstWhere('email', 'rina@example.com');
    expect($user->hasRole('Bos'))->toBeTrue()
        ->and(Hash::check('rahasia-123', $user->password))->toBeTrue();
});

it('refuses to hand out a role stronger than your own', function (string $role) {
    $this->actingAs(User::factory()->create()->assignRole('Staf'))
        ->post('/app/users', ['name' => 'Rina', 'email' => 'rina@example.com', 'password' => 'rahasia-123', 'roles' => [$role]])
        ->assertSessionHasErrors('roles.0');

    expect(User::where('email', 'rina@example.com')->exists())->toBeFalse();
})->with(['admin', 'Bos']);

it('refuses to change or delete an account stronger than your own', function () {
    $admin = User::factory()->admin()->create();
    $this->actingAs(User::factory()->create()->assignRole('Staf'));

    $this->put("/app/users/{$admin->id}", ['name' => 'X', 'email' => 'x@example.com', 'password' => 'diambil-alih'])->assertForbidden();
    $this->delete("/app/users/{$admin->id}")->assertForbidden();
    $this->post('/app/users/bulk', ['action' => 'delete', 'ids' => [$admin->id]])->assertForbidden();

    expect(Hash::check('password', $admin->refresh()->password))->toBeTrue();
});

it('never changes your own roles and keeps the password when it is left empty', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->put("/app/users/{$admin->id}", ['name' => 'Baru', 'email' => $admin->email, 'password' => ''])->assertRedirect('/app/users');

    expect($admin->refresh()->name)->toBe('Baru')
        ->and($admin->isAdmin())->toBeTrue()
        ->and(Hash::check('password', $admin->password))->toBeTrue();
});

it('deletes nobody when your own account is among the ticked rows', function () {
    $admin = User::factory()->admin()->create();
    $other = User::factory()->create();

    $this->actingAs($admin)->post('/app/users/bulk', ['action' => 'delete', 'ids' => [$other->id, $admin->id]])->assertSessionHasErrors('form');

    expect($other->refresh()->trashed())->toBeFalse();
});

it('shows only the menu a user may open', function () {
    $this->actingAs(User::factory()->create()->assignRole('Bos'))->get('/app')->assertInertia(fn (AssertableInertia $page) => $page
        ->where('menu', fn ($menu) => collect($menu)->pluck('label')->all() === ['Beranda', 'Penjualan', 'Akses'])
        ->where('messages', null)
        ->missing('auth.user.password'));
});

it('sends you to the account page for your own email and password', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->put("/app/users/{$admin->id}", ['name' => 'Baru', 'email' => 'lain@example.com', 'password' => 'diambil-alih'])
        ->assertSessionHasErrors(['email', 'password']);

    expect(Hash::check('password', $admin->refresh()->password))->toBeTrue()->and($admin->email)->not->toBe('lain@example.com');
});
