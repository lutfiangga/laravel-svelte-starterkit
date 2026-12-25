<?php

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Services\RemoteFileService;
use Database\Seeders\AccessSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Answers for DNS, so the tests need no network. Unknown names resolve to nothing.
 */
function fakeDns(array $hosts): void
{
    app()->instance(RemoteFileService::class, new class($hosts) extends RemoteFileService
    {
        public function __construct(private array $hosts) {}

        protected function resolve(string $host): array
        {
            return filter_var($host, FILTER_VALIDATE_IP) ? [$host] : (array) ($this->hosts[$host] ?? []);
        }
    });
}

beforeEach(function () {
    Http::preventStrayRequests();
    fakeDns(['foto.test' => '93.184.215.14', 'dalam.test' => '10.0.0.5', 'campur.test' => ['93.184.215.14', '127.0.0.1']]);
    $this->png = UploadedFile::fake()->image('a.png', 40, 20)->getContent();
});

it('saves a product image from a link, as WebP', function () {
    Storage::fake('local');
    $this->seed(AccessSeeder::class);
    Http::fake(['https://foto.test/kopi?lebar=40' => Http::response($this->png)]);

    $this->actingAs(User::factory()->admin()->create())->post('/app/products', [
        'category_id' => Category::factory()->create()->id, 'sku' => 'A-1', 'name' => 'Kopi', 'price' => 1000,
        'stock' => 1, 'status' => 'draft', 'image_link' => 'https://foto.test/kopi?lebar=40',
    ])->assertSessionHasNoErrors();

    expect(getimagesizefromstring(Storage::disk('local')->get(Product::sole()->image))['mime'])->toBe('image/webp');
});

it('holds a linked file to the same rules as an upload', function () {
    $this->seed(AccessSeeder::class);
    Http::fake(['https://foto.test/*' => Http::response('<?php echo 1;')]);

    $this->actingAs(User::factory()->admin()->create())->post('/app/products', ['image_link' => 'https://foto.test/foto.png'])
        ->assertSessionHasErrors(['image' => 'Gambar harus berupa JPG, PNG atau WebP.']);
});

it('never downloads for a guest or for someone who may not save', function () {
    Http::fake();

    $this->post('/app/products', ['image_link' => 'https://foto.test/a.png'])->assertRedirect('/login');
    $this->post('/contact-messages', ['attachment_link' => 'https://foto.test/a.png']);
    $this->actingAs(User::factory()->create())->post('/app/products', ['image_link' => 'https://foto.test/a.png'])->assertForbidden();

    Http::assertNotSent(fn ($request) => str_contains($request->url(), 'foto.test'));
});

it('refuses addresses that are not plain public https', function (string $url) {
    Http::fake();

    expect(fn () => app(RemoteFileService::class)->fetch($url, 'image'))->toThrow(ValidationException::class, 'Link tidak bisa diambil');
    Http::assertNothingSent();
})->with([
    'http' => 'http://foto.test/a.png',
    'file' => 'file:///etc/passwd',
    'other port' => 'https://foto.test:8443/a.png',
    'login in the address' => 'https://foto.test@127.0.0.1/a.png',
    'this server' => 'https://127.0.0.1/a.png',
    'cloud metadata' => 'https://169.254.169.254/latest/meta-data',
    'shared network' => 'https://100.64.0.1/a.png',
    'IPv6' => 'https://[::1]/a.png',
    'name of an internal machine' => 'https://dalam.test/a.png',
    'name with one internal address' => 'https://campur.test/a.png',
    'unknown name' => 'https://tidak-ada.test/a.png',
]);

it('follows a redirect to a public address, but not into the internal network', function () {
    Http::fake([
        'https://foto.test/ok' => Http::response('', 302, ['Location' => '/a.png']),
        'https://foto.test/a.png' => Http::response($this->png),
        'https://foto.test/jahat' => Http::response('', 302, ['Location' => 'https://dalam.test/rahasia']),
        'https://foto.test/putar' => Http::response('', 302, ['Location' => '/putar']),
        'https://dalam.test/*' => Http::response($this->png),
    ]);
    $service = app(RemoteFileService::class);

    expect($service->fetch('https://foto.test/ok', 'image')->getClientOriginalName())->toBe('link.png')
        ->and(fn () => $service->fetch('https://foto.test/jahat', 'image'))->toThrow(ValidationException::class)
        ->and(fn () => $service->fetch('https://foto.test/putar', 'image'))->toThrow(ValidationException::class);
    Http::assertNotSent(fn ($request) => str_contains($request->url(), 'dalam.test'));
});

it('refuses a missing file, an empty one and one that is too large', function (int $status, int $bytes) {
    Http::fake(['*' => Http::response(str_repeat('x', $bytes), $status)]);

    expect(fn () => app(RemoteFileService::class)->fetch('https://foto.test/a.png', 'image'))->toThrow(ValidationException::class);
})->with([[404, 10], [200, 0], [200, 5 * 1024 * 1024 + 1]]);
