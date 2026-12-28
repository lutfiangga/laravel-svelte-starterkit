<?php

use App\Models\ContactMessage;
use App\Models\Order;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Models\WafRule;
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
        ->post('/app/users', ['name' => 'Rina', 'email' => 'rina@example.com', 'password' => 'Rahasia-123', 'roles' => ['Bos']])
        ->assertRedirect('/app/users');

    $user = User::firstWhere('email', 'rina@example.com');
    expect($user->hasRole('Bos'))->toBeTrue()
        ->and(Hash::check('Rahasia-123', $user->password))->toBeTrue();
});

it('refuses to hand out a role stronger than your own', function (string $role) {
    $this->actingAs(User::factory()->create()->assignRole('Staf'))
        ->post('/app/users', ['name' => 'Rina', 'email' => 'rina@example.com', 'password' => 'Rahasia-123', 'roles' => [$role]])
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

it('asks for a strong password', function (string $password, string $message) {
    $this->actingAs(User::factory()->admin()->create())
        ->post('/app/users', ['name' => 'Rina', 'email' => 'rina@example.com', 'password' => $password])
        ->assertSessionHasErrors(['password' => $message]);
})->with([
    ['Ab-1234', 'Kata sandi minimal 8 karakter.'],
    ['rahasia-123', 'Kata sandi harus punya huruf besar dan huruf kecil.'],
    ['Rahasia-abc', 'Kata sandi harus punya angka.'],
    ['Rahasia1234', 'Kata sandi harus punya simbol, misalnya ! atau -.'],
]);

it('deletes for good only what is in the trash, and never an account stronger than your own', function (string $url, string $model) {
    Permission::findOrCreate('user.purge');
    $record = $model::factory()->create();
    $this->actingAs(User::factory()->admin()->create())->delete("/app/{$url}/{$record->id}/purge")->assertNotFound();

    $record->delete();
    $this->get("/app/{$url}?trashed=1")->assertInertia(fn ($page) => $page->where('can.purge', true));
    $this->delete("/app/{$url}/{$record->id}/purge")->assertSessionHasNoErrors();
    expect($model::withTrashed()->find($record->id))->toBeNull();

    $admin = User::factory()->admin()->create();
    $admin->delete();
    $this->actingAs(User::factory()->create()->givePermissionTo('user.purge'))->delete("/app/users/{$admin->id}/purge")->assertForbidden();
})->with([['users', User::class], ['orders', Order::class], ['contact-messages', ContactMessage::class], ['waf-rules', WafRule::class]]);
