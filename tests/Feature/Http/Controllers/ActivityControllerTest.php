<?php

use App\Models\Activity;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\AccessSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(AccessSeeder::class);
    $this->actingAs(User::factory()->create(['name' => 'Rina'])->assignRole('admin'));
    Activity::record('updated', Product::factory()->create(['name' => 'Kopi Gayo']), ['price']);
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
