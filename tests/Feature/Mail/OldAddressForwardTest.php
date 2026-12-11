<?php

// Links in emails sent before the domain move (brain/Features/email-links-fix.md): the old address forwards to the new one.

beforeEach(function () {
    config(['app.url' => 'https://new.example', 'ministry.old_host' => 'old.example']);
});

it('forwards the old address to the same page on the new one', function () {
    $this->get('https://old.example/reset-password/abc?email=a%40b.co&x=1')
        ->assertStatus(302)
        ->assertHeader('Location', 'https://new.example/reset-password/abc?email=a%40b.co&x=1');
    $this->get('http://OLD.example:443/')->assertHeader('Location', 'https://new.example/');
});

it('only ever forwards to our own site', function (string $path) {
    $location = $this->call('GET', 'https://old.example/', server: ['REQUEST_URI' => $path])->headers->get('Location');

    expect(parse_url($location, PHP_URL_HOST))->toBe('new.example')
        ->and($location)->toStartWith('https://new.example/');
})->with(['//evil.example/x', '/\\evil.example', '@evil.example/', '.evil.example/', 'https://evil.example/x']);

it('never forwards a form post', function () {
    // No Location at all (the host check's 400) is fine too.
    expect((string) $this->post('https://old.example/login')->headers->get('Location'))->not->toStartWith('https://new.example/login');
});

it('leaves other addresses alone', function (string $host) {
    expect((string) $this->get("https://{$host}/up")->headers->get('Location'))->toBe('');
})->with(['new.example', 'evil.example', 'old.example.evil.example', 'sub.old.example']);

it('does not loop when the new address is not set', function () {
    config(['app.url' => '']);

    $this->get('https://old.example/up')->assertOk();
});

it('does not loop when the old address is the current one, or is not set', function (?string $old) {
    config(['app.url' => 'https://old.example', 'ministry.old_host' => $old]);

    $this->get('https://old.example/up')->assertOk();
})->with(['old.example', null, '']);
