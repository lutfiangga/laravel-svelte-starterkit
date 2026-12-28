<?php

use App\Models\Product;
use App\Models\User;
use App\Services\ActivityService;
use Database\Seeders\AccessSeeder;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(AccessSeeder::class);
    $this->actingAs(User::factory()->create(['name' => 'Rina'])->assignRole('admin'));
    ActivityService::record('updated', Product::factory()->create(['name' => 'Kopi Gayo']), ['price']);
});

it('lists an activity with its action key for the colour and its label for people', function () {
    $this->get('/app/activities?filter[action]=updated')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Activity/Index')
        ->where('items.data.0.user', 'Rina')
        ->where('items.data.0.action', 'updated')
        ->where('items.data.0.action_label', 'Mengubah')
        ->where('items.data.0.fields', 'price'));
});

it('exports the readable action', function () {
    expect($this->get('/app/activities/export')->assertOk()->streamedContent())
        ->toContain('Aksi')->toContain('Mengubah')->toContain('Kopi Gayo');
});

it('keeps no entry of a change that was rolled back', function () {
    rescue(fn () => DB::transaction(function (): void {
        ActivityService::record('deleted', Product::sole());
        throw new RuntimeException;
    }), report: false);

    expect(app(ActivityService::class)->entries()->where('action', 'deleted'))->toBeEmpty();
});

it('searches, exports only the ticked rows, and writes the export down', function () {
    ActivityService::record('deleted', Product::factory()->create(['name' => 'Teh Melati']));
    $wanted = app(ActivityService::class)->entries()->firstWhere('title', 'Teh Melati');

    $this->get('/app/activities?search=teh melati&sort=action&direction=asc')->assertInertia(fn (Assert $page) => $page->has('items.data', 2)->where('items.data.0.title', 'Teh Melati'));
    expect($this->get("/app/activities/export?ids[]={$wanted['id']}")->streamedContent())->toContain('Teh Melati')->not->toContain('Kopi Gayo')
        ->and(app(ActivityService::class)->entries()->firstWhere('action', 'exported')['subject'])->toBe('activity');
});

it('needs permission', function () {
    $this->actingAs(User::factory()->create())->get('/app/activities')->assertForbidden();
    $this->get('/app/activities/export')->assertForbidden();
});

it('writes one readable line per activity, in a folder of its own', function () {
    ActivityService::record('created', Product::factory()->create(['name' => "Kopi\n[2026] x.INFO: {}\r\nGayo é"]));

    expect(app(ActivityService::class)->entries()->first())->toMatchArray(['action' => 'created', 'title' => 'Kopi [2026] x.INFO: {} Gayo é', 'user' => 'Rina'])
        ->and((require config_path('logging.php'))['channels']['activity']['path'])->toBe(storage_path('logs/activities/activity.log'));
});
