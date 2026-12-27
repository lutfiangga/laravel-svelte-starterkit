<?php

use App\Models\User;
use Illuminate\Support\Facades\Route;

it('asks for the password before a protected page, then lets you through', function () {
    Route::get('/uji-rahasia', fn () => 'rahasia')->middleware(['web', 'auth', 'password.confirm']);
    $this->actingAs(User::factory()->create());

    $this->get('/uji-rahasia')->assertRedirect('/confirm-password');
    $this->get('/confirm-password')->assertOk();
    $this->post('/confirm-password', ['password' => 'salah'])->assertSessionHasErrors('password');
    $this->get('/uji-rahasia')->assertRedirect('/confirm-password');

    $this->post('/confirm-password', ['password' => 'password'])->assertRedirect('/uji-rahasia');
    $this->get('/uji-rahasia')->assertOk();
});
