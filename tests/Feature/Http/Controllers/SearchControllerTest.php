<?php

use App\Models\Category;
use App\Models\FirewallEvent;
use App\Models\Order;
use App\Models\Permission;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\AccessSeeder;

it('finds records in every module and links to them', function () {
    $product = Product::factory()->create(['name' => 'Kopi Gayo', 'sku' => 'PRD-9001']);
    $order = Order::factory()->create(['number' => 'ORD-1', 'customer' => 'Toko Kopi Senja']);
    Product::factory()->create(['name' => 'Kopi Lama'])->delete();

    $this->actingAs(User::factory()->admin()->create())->getJson('/app/search?search=kopi')
        ->assertOk()
        ->assertExactJson(['groups' => [
            ['label' => 'Produk', 'icon' => 'box', 'more' => null, 'items' => [['label' => 'Kopi Gayo', 'detail' => 'PRD-9001', 'href' => "/app/products/{$product->id}"]]],
            ['label' => 'Pesanan', 'icon' => 'cart', 'more' => null, 'items' => [['label' => 'ORD-1', 'detail' => 'Toko Kopi Senja', 'href' => "/app/orders/{$order->id}"]]],
        ]]);
});

it('shows five per module and links to the rest', function () {
    Category::factory()->count(6)->sequence(fn ($sequence) => ['name' => "Rempah {$sequence->index}", 'description' => null])->create();

    $this->actingAs(User::factory()->admin()->create())->getJson('/app/search?search=rempah')
        ->assertJsonCount(5, 'groups.0.items')
        ->assertJsonPath('groups.0.more', '/app/categories?search=rempah');
});

it('leaves out modules the user may not open', function () {
    $this->seed(AccessSeeder::class);
    Product::factory()->create(['name' => 'Kopi Gayo']);
    Order::factory()->create(['customer' => 'Toko Kopi Senja']);
    $user = User::factory()->create();
    $this->actingAs($user);

    $this->getJson('/app/search?search=kopi')->assertExactJson(['groups' => []]);

    $user->givePermissionTo(Permission::findByName('order.view'));
    $this->getJson('/app/search?search=kopi')->assertJsonCount(1, 'groups')->assertJsonPath('groups.0.label', 'Pesanan');
});

it('refuses guests and terms that are too short', function () {
    $this->getJson('/app/search?search=kopi')->assertUnauthorized();

    $this->actingAs(User::factory()->admin()->create())->getJson('/app/search?search=k')->assertUnprocessable();
});

it('may be used to look for an attack', function () {
    $this->actingAs(User::factory()->admin()->create())->getJson('/app/search?search=%2F.env')->assertOk();

    expect(FirewallEvent::count())->toBe(0);
});
