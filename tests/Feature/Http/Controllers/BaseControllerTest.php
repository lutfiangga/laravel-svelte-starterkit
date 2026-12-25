<?php

use App\Http\Controllers\ContactMessageController;
use App\Models\ContactMessage;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;

beforeEach(function () {
    Route::middleware('web')->group(fn () => Route::crud('messages', ContactMessageController::class));
    Route::getRoutes()->refreshNameLookups();
});

function signInWithFullAccess(): void
{
    Gate::before(fn (User $user) => true);
    test()->actingAs(User::factory()->create());
}

$valid = ['name' => 'Sari', 'email' => 'sari@example.com', 'message' => 'Pesan yang cukup panjang.'];

it('refuses every protected action when the policy does not allow it', function (string $method, string $uri) use ($valid) {
    $message = ContactMessage::factory()->create(['name' => 'Rina']);
    if (str_contains($uri, 'restore')) {
        $message->delete();
    }
    $uri = str_replace('ID', (string) $message->id, $uri);

    $this->call($method, $uri, $valid)->assertForbidden();
    $this->actingAs(User::factory()->create())->call($method, $uri, $valid)->assertForbidden();

    expect($message->refresh()->name)->toBe('Rina');
})->with([
    'list' => ['GET', '/messages'],
    'show' => ['GET', '/messages/ID'],
    'edit' => ['GET', '/messages/ID/edit'],
    'update' => ['PUT', '/messages/ID'],
    'delete' => ['DELETE', '/messages/ID'],
    'restore' => ['POST', '/messages/ID/restore'],
    'file' => ['GET', '/messages/ID/files/attachment'],
]);

it('lists records with only the resource fields', function () {
    signInWithFullAccess();
    ContactMessage::factory()->create(['name' => 'Rina']);

    $this->get('/messages?search=Rina')->assertInertia(fn (AssertableInertia $page) => $page
        ->component('ContactMessage/Index', false)
        ->has('items.data', 1)
        ->where('items.data.0.name', 'Rina')
        ->missing('items.data.0.created_ip')
        ->where('items.meta.total', 1)
        ->where('options.search', 'Rina')
        ->where('can.create', true));
});

it('creates, updates, deletes and restores a record', function () use ($valid) {
    signInWithFullAccess();

    $this->post('/messages', $valid)->assertRedirect('/messages');
    $message = ContactMessage::sole();

    $this->put("/messages/{$message->id}", [...$valid, 'name' => 'Dewi'])->assertRedirect('/messages');
    expect($message->refresh()->name)->toBe('Dewi');

    $this->from('/messages?page=2')->delete("/messages/{$message->id}")->assertRedirect('/messages?page=2');
    expect($message->refresh()->trashed())->toBeTrue();
    $this->get("/messages/{$message->id}")->assertNotFound();

    $this->post("/messages/{$message->id}/restore")->assertRedirect();
    expect($message->refresh()->trashed())->toBeFalse();
});

it('validates on update and leaves the record unchanged', function () use ($valid) {
    signInWithFullAccess();
    $message = ContactMessage::factory()->create(['name' => 'Rina']);

    $this->put("/messages/{$message->id}", [...$valid, 'name' => ''])->assertSessionHasErrors(['name' => 'Isi nama kamu.']);

    expect($message->refresh()->name)->toBe('Rina');
});

it('opens only the action its permission names', function () {
    Gate::define('contact-message.view', fn (User $user) => true);
    $message = ContactMessage::factory()->create();
    $this->actingAs(User::factory()->create());

    $this->get('/messages')->assertInertia(fn (AssertableInertia $page) => $page
        ->component('ContactMessage/Index', false)
        ->where('can', ['create' => true, 'update' => false, 'delete' => false, 'restore' => false, 'purge' => false, 'export' => false, 'import' => false]));
    $this->delete("/messages/{$message->id}")->assertForbidden();
});

it('ignores the trashed option without the restore permission', function () {
    Gate::define('contact-message.view', fn (User $user) => true);
    ContactMessage::factory()->create()->delete();
    $this->actingAs(User::factory()->create());

    $this->get('/messages?trashed=1')->assertInertia(fn (AssertableInertia $page) => $page
        ->component('ContactMessage/Index', false)
        ->has('items.data', 0));
});

it('opens only the actions the module lists and hides the other buttons', function () {
    Route::middleware('web')->group(fn () => Route::crud('reports', ContactMessageController::class, ['view', 'update']));
    Route::getRoutes()->refreshNameLookups();
    signInWithFullAccess();
    $message = ContactMessage::factory()->create();

    $this->get('/reports')->assertInertia(fn (AssertableInertia $page) => $page
        ->component('ContactMessage/Index', false)
        ->where('can', ['create' => false, 'update' => true, 'delete' => false, 'restore' => false, 'purge' => false, 'export' => false, 'import' => false]));
    $this->get("/reports/{$message->id}/edit")->assertOk();
    $this->post('/reports')->assertMethodNotAllowed();
    $this->delete("/reports/{$message->id}")->assertMethodNotAllowed();
    $this->post("/reports/{$message->id}/restore")->assertNotFound();

    expect($message->refresh()->trashed())->toBeFalse();
});

it('refuses a misspelled action name', function () {
    Route::crud('reports', ContactMessageController::class, ['veiw']);
})->throws(InvalidArgumentException::class);

it('exports every module that offers it', function () {
    $this->actingAs(User::factory()->admin()->create());

    foreach (Route::getRoutes()->getRoutesByName() as $name => $route) {
        if (Str::is('admin.*.export', $name)) {
            $this->get($route->uri())->assertOk();
        }
    }
});
