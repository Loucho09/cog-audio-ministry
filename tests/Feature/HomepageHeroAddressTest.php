<?php

use App\Models\Branch;

// The main church's address sits under the hero tagline (people search Google for our location).

beforeEach(fn () => $this->withoutVite());

it('shows the main church address and directions in the hero', function () {
    Branch::factory()->create(['name' => 'COG Main Test', 'is_main' => true, 'address' => '12 Sample St, Cavite', 'latitude' => null, 'longitude' => null, 'map_url' => null]);

    $html = $this->get('/')->assertOk()->getContent();
    $hero = str($html)->after('class="imm-hero"')->before('class="imm-hero-dock"');

    expect((string) $hero)->toContain('class="imm-where"')
        ->toContain('12 Sample St, Cavite')
        ->toContain('https://www.google.com/maps/search/?api=1&amp;query=12%20Sample%20St%2C%20Cavite')
        ->toContain('href="#churches"');
});

it('hides the hero address when the main church has none', function () {
    Branch::factory()->create(['is_main' => true, 'address' => null]);

    expect($this->get('/')->assertOk()->getContent())->not->toContain('class="imm-where"');
});

it('prefers the saved map link, then the pin, for directions', function () {
    $branch = Branch::factory()->make(['map_url' => 'https://maps.app.goo.gl/abc', 'latitude' => 14.3, 'longitude' => 120.9, 'address' => 'x']);
    expect($branch->directionsUrl())->toBe('https://maps.app.goo.gl/abc');

    $branch->map_url = null;
    expect($branch->directionsUrl())->toBe('https://www.google.com/maps/search/?api=1&query=14.3000000,120.9000000');

    $branch->forceFill(['latitude' => null, 'longitude' => null, 'address' => '']);
    expect($branch->directionsUrl())->toBeNull();
});
