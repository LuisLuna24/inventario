<?php

test('returns a successful response', function () {
    $response = $this->get(route('home'));

    $response->assertOk();
});

test('the landing links the quote button to the configured WhatsApp number', function () {
    config(['services.whatsapp.number' => '52 56 0000 0000']);

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('https://wa.me/525600000000?text=', false)
        ->assertSee('Cotizar por WhatsApp');
});
