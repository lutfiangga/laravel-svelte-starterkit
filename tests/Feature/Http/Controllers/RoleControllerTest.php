<?php

use App\Models\Role;
use App\Models\User;
use Database\Seeders\AccessSeeder;

beforeEach(function () {
    $this->seed(AccessSeeder::class);
    $this->role = Role::findOrCreate('Kasir')->givePermissionTo('order.view');
});

it('lets an admin create, change and delete a role', function () {
    $this->actingAs(User::factory()->admin()->create());

    $this->post('/app/roles', ['name' => 'Gudang', 'permissions' => ['product.view']])->assertRedirect('/app/roles');
    $role = Role::findByName('Gudang');
    expect($role->hasPermissionTo('product.view'))->toBeTrue();

    $this->put("/app/roles/{$role->id}", ['name' => 'Gudang', 'permissions' => []])->assertRedirect('/app/roles');
    expect($role->refresh()->permissions)->toBeEmpty();

    $this->post('/app/roles/bulk', ['action' => 'delete', 'ids' => [$role->id]])->assertSessionHasNoErrors();
    expect(Role::where('name', 'Gudang')->exists())->toBeFalse();
});

it('refuses permissions the user does not hold', function () {
    $user = User::factory()->create()->givePermissionTo(['role.view', 'role.create', 'role.update', 'role.delete']);
    $this->actingAs($user);

    $this->post('/app/roles', ['name' => 'Kuat', 'permissions' => ['user.update']])->assertSessionHasErrors('permissions.0');
    $this->put("/app/roles/{$this->role->id}", ['name' => 'Kasir', 'permissions' => []])->assertForbidden();
    $this->post('/app/roles/bulk', ['action' => 'delete', 'ids' => [$this->role->id]])->assertForbidden();
});

it('protects the admin role and roles in use', function () {
    $admin = User::factory()->admin()->create();
    User::factory()->create()->assignRole('Kasir');
    $adminRole = Role::findByName('admin');
    $this->actingAs($admin);

    $this->put("/app/roles/{$adminRole->id}", ['name' => 'x'])->assertForbidden();
    $this->delete("/app/roles/{$adminRole->id}")->assertForbidden();
    $this->delete("/app/roles/{$this->role->id}")->assertSessionHasErrors('form');
    $this->post('/app/roles', ['name' => 'admin'])->assertSessionHasErrors('name');
});

it('refuses every role page without permission', function (string $method, string $uri) {
    $this->actingAs(User::factory()->create())->call($method, str_replace('ID', (string) $this->role->id, $uri))->assertForbidden();
})->with([['GET', '/app/roles'], ['GET', '/app/roles/create'], ['GET', '/app/roles/ID/edit'], ['DELETE', '/app/roles/ID'], ['POST', '/app/roles/bulk']]);
