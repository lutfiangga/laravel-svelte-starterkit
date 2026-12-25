<?php

use App\Http\Controllers\Controller;
use App\Http\Resources\BaseResource;
use App\Models\ContactMessage;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');
    Storage::disk('local')->put('contact_messages/a.pdf', 'isi');

    $controller = new class extends Controller
    {
        public function show(string $id, string $field)
        {
            return $this->downloadFile(ContactMessage::findOrFail($id), $field);
        }
    };
    Route::middleware('web')->get('/files/{id}/{field}', fn (string $id, string $field) => $controller->show($id, $field));
});

it('refuses a private file unless a policy allows it', function () {
    $message = ContactMessage::factory()->create(['attachment' => 'contact_messages/a.pdf']);

    $this->get("/files/{$message->id}/attachment")->assertForbidden();
    $this->actingAs(User::factory()->create())->get("/files/{$message->id}/attachment")->assertForbidden();
});

it('downloads a permitted file and returns 404 for a column that is not a file', function () {
    $message = ContactMessage::factory()->create(['attachment' => 'contact_messages/a.pdf']);
    Gate::before(fn (User $user) => true);
    $this->actingAs(User::factory()->create());

    $this->get("/files/{$message->id}/attachment")->assertOk()->assertDownload('a.pdf');
    $this->get("/files/{$message->id}/email")->assertNotFound();
});

it('lets the browser reuse a file only after the permission is checked again', function () {
    $message = ContactMessage::factory()->create(['attachment' => 'contact_messages/a.pdf']);
    $this->actingAs(User::factory()->create());
    $url = "/files/{$message->id}/attachment";

    $this->get($url)->assertForbidden();
    Gate::before(fn (User $user) => true);
    $first = $this->get($url)->assertOk();
    expect($first->headers->get('Cache-Control'))->toContain('private')->toContain('no-cache');

    $this->withHeader('If-None-Match', $first->headers->get('ETag'))->get($url)->assertStatus(304);
    $message->update(['attachment' => 'contact_messages/b.pdf']);
    Storage::disk('local')->put('contact_messages/b.pdf', 'baru');
    $this->withHeader('If-None-Match', $first->headers->get('ETag'))->get($url)->assertOk();
});

it('exposes only the listed fields through a resource', function () {
    $message = ContactMessage::factory()->create(['name' => 'Rina']);
    $resource = new class($message) extends BaseResource
    {
        protected function fields(Request $request): array
        {
            return ['name' => $this->resource->name];
        }
    };

    expect(array_keys($resource->resolve()))->toBe(['id', 'name', 'created_at', 'updated_at']);
});
