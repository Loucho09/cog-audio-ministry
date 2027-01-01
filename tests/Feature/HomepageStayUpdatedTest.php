<?php

use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->withoutVite());

it('shows the Facebook link and hides Messenger when its URL is empty', function () {
    config(['ministry.facebook_url' => 'https://www.facebook.com/example', 'ministry.messenger_url' => null]);

    $response = $this->get('/')
        ->assertOk()
        ->assertSee('id="contact"', false)
        ->assertSee('Follow us for service updates and ministry news')
        ->assertSee('aria-label="example on Facebook (opens in a new tab)">example</a>', false)
        ->assertSee('https://www.facebook.com/example', false)
        ->assertDontSee('Message us on Messenger');

    expect(strtolower($response->getContent()))->not->toContain('satellite');
});

it('shows the Messenger button when its URL is set', function () {
    config(['ministry.facebook_url' => 'https://www.facebook.com/example', 'ministry.messenger_url' => 'https://m.me/example']);

    $this->get('/')
        ->assertOk()
        ->assertSee('Message us on Messenger')
        ->assertSee('https://m.me/example', false);
});

it('hides the links but keeps the contact section when both URLs are empty', function () {
    config(['ministry.facebook_url' => null, 'ministry.messenger_url' => null, 'ministry.address' => null]);

    $this->get('/')
        ->assertOk()
        ->assertSee('id="contact"', false)
        ->assertSee('Facebook page to be added')
        ->assertSee('Messenger: coming soon')
        ->assertSee('Address: coming soon')
        ->assertDontSee('Follow us on Facebook')
        ->assertDontSee('Message us on Messenger');
});

it('names the brand link with its visible text, Dasmariñas included, on the homepage and login', function () {
    config(['ministry.name' => 'COG Audio Ministry', 'ministry.subheader' => 'Dasmariñas']);

    $this->get('/')->assertOk()->assertSee('class="imm-brand" href="#top" aria-label="COG Audio Ministry Dasmariñas home"', false);
    $this->get('/login')->assertOk()->assertSee('aria-label="COG Audio Ministry Dasmariñas home"', false);
});
