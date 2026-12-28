<?php

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Services\ActivityService;
use Database\Seeders\AccessSeeder;
use Illuminate\Http\UploadedFile;
use Inertia\Testing\AssertableInertia;

const HEADINGS = "Kode;Nama;Kategori;Harga;Stok;Status;Keterangan\n";

beforeEach(function () {
    $this->seed(AccessSeeder::class);
    $this->category = Category::factory()->create(['name' => 'Kopi']);
    $this->actingAs(User::factory()->admin()->create());
});

function importCsv(string $content)
{
    return test()->post('/app/products/import', ['file' => UploadedFile::fake()->createWithContent('produk.csv', $content)]);
}

it('changes the status of the ticked rows with the rules of the form', function () {
    $products = Product::factory(2)->for($this->category)->create();
    $other = Product::factory()->for($this->category)->create();
    $input = ['action' => 'update', 'ids' => $products->modelKeys(), 'field' => 'status'];

    $this->post('/app/products/bulk', [...$input, 'value' => 'ngawur'])->assertSessionHasErrors('status');
    $this->post('/app/products/bulk', [...$input, 'field' => 'price', 'value' => 1])->assertSessionHasErrors('field');
    $this->post('/app/products/bulk', [...$input, 'value' => 'archived'])->assertSessionHasNoErrors();

    expect(Product::where('status', 'archived')->pluck('id')->all())->toBe($products->modelKeys())
        ->and($other->refresh()->status)->toBe('active');
});

it('deletes, restores and purges ticked rows', function () {
    $ids = Product::factory(2)->for($this->category)->create()->modelKeys();

    $this->post('/app/products/bulk', ['action' => 'purge', 'ids' => $ids])->assertNotFound();
    $this->post('/app/products/bulk', ['action' => 'delete', 'ids' => $ids]);
    expect(Product::count())->toBe(0);
    $this->post('/app/products/bulk', ['action' => 'restore', 'ids' => [$ids[0]]]);
    expect(Product::count())->toBe(1);
    $this->post('/app/products/bulk', ['action' => 'purge', 'ids' => [$ids[1]]]);
    expect(Product::withTrashed()->count())->toBe(1);
});

it('exports what the filters show and defuses spreadsheet formulas', function () {
    Product::factory()->for($this->category)->create(['name' => '=HYPERLINK("x")', 'status' => 'draft']);
    Product::factory()->for($this->category)->create(['name' => 'Tidak ikut', 'status' => 'active']);

    $csv = $this->get('/app/products/export?filter[status]=draft')->assertOk()->streamedContent();

    expect($csv)->toContain("'=HYPERLINK", 'Kopi', 'Draf')->not->toContain('Tidak ikut')
        ->and(app(ActivityService::class)->entries()->where('action', 'exported'))->toHaveCount(1);
});

it('imports rows using the words people see on screen', function () {
    importCsv("\xEF\xBB\xBF".HEADINGS."A-1;Kopi Aceh;Kopi;50000;3;Draf;\nA-2;Kopi Bali;Kopi;60000;0;Dijual;Enak\n\n")->assertSessionHasNoErrors();

    expect(Product::orderBy('sku')->get(['sku', 'price', 'status', 'category_id'])->toArray())->toMatchArray([
        ['sku' => 'A-1', 'price' => 50000, 'status' => 'draft', 'category_id' => $this->category->id],
        ['sku' => 'A-2', 'price' => 60000, 'status' => 'active', 'category_id' => $this->category->id],
    ]);
});

it('saves nothing when one row is wrong and names the line', function () {
    importCsv(HEADINGS."A-1;Kopi Aceh;Kopi;50000;3;Dijual;\nA-1;Kopi Bali;Kopi;60000;0;Dijual;\nA-3;Teh;Teh;1000;1;Dijual;\n")
        ->assertSessionHasErrors('file');

    expect(session('errors')->first('file'))->toContain('Baris 3: Kode ini sudah dipakai', 'Baris 4: Kategori kosong')
        ->and(Product::count())->toBe(0);
});

it('explains a file with missing columns or no rows', function (string $content, string $message) {
    importCsv($content)->assertSessionHasErrors('file');

    expect(session('errors')->first('file'))->toContain($message);
})->with([
    'wrong headings' => ["Kode;Nama\nA;B\n", 'Kolom ini tidak ada'],
    'no rows' => [HEADINGS, 'belum berisi data'],
]);

it('starts a new form from a copy without saving anything', function () {
    $product = Product::factory()->for($this->category)->create();

    $this->get("/app/products/create?from={$product->id}")->assertInertia(fn (AssertableInertia $page) => $page
        ->component('Product/Form')->where('item', null)->where('copy.name', $product->name));

    expect(Product::count())->toBe(1);
});

it('refuses export, import and purge without their own permission', function (string $method, string $uri) {
    $product = Product::factory()->for($this->category)->create();
    $product->delete();
    $user = User::factory()->create()->givePermissionTo(['product.view', 'product.create', 'product.update', 'product.delete']);

    $this->actingAs($user)->call($method, str_replace('ID', (string) $product->id, $uri))->assertForbidden();
})->with([['GET', '/app/products/export'], ['GET', '/app/products/import'], ['POST', '/app/products/import'], ['DELETE', '/app/products/ID/purge']]);

it('keeps a category that still has products', function () {
    Product::factory()->for($this->category)->create();

    $this->delete("/app/categories/{$this->category->id}")->assertSessionHasErrors('form');

    expect($this->category->refresh()->trashed())->toBeFalse();
});

it('logs the names of changed fields, never their values', function () {
    $product = Product::factory()->for($this->category)->create();

    $product->update(['price' => 987654]);

    expect(app(ActivityService::class)->entries()->firstWhere('action', 'updated')['fields'])->toBe('price')
        ->and(app(ActivityService::class)->entries()->toJson())->not->toContain('987654');
});

it('opens every page of the panel', function (string $uri) {
    $this->get($uri)->assertOk();
})->with(['/app', '/app/products', '/app/categories', '/app/orders', '/app/contact-messages', '/app/users', '/app/users/create', '/app/roles', '/app/roles/create', '/app/activities', '/app/firewall-rules', '/app/firewall-rules/create', '/app/waf-rules', '/app/waf-rules/create', '/app/firewall-events', '/app/system-logs', '/app/account']);

it('shows live rows when trashed is switched off in the address', function () {
    Product::factory()->for($this->category)->create();

    $this->get('/app/products?trashed=0')->assertInertia(fn (AssertableInertia $page) => $page->has('items.data', 1)->missing('options.trashed'));
});
