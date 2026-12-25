<?php

test('returns a successful response', function () {
    $response = $this->get(route('home'));

    $response->assertOk();
});

test('shows the contact page to guests', function () {
    $this->get(route('contact'))->assertOk();
});
