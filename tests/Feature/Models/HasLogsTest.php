<?php

use App\Models\ContactMessage;
use App\Models\User;

it('hides credentials and log columns when a user is serialized', function () {
    expect(User::factory()->create()->fresh()->toArray())
        ->not->toHaveKeys(['password', 'remember_token', 'deleted', 'created_ip', 'updated_ip']);
});

it('can replicate a stored record', function () {
    $copy = ContactMessage::factory()->create()->fresh()->replicate();

    expect($copy->save())->toBeTrue();
});
