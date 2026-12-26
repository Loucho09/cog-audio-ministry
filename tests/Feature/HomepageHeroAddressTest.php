<?php

use App\Models\Branch;

// Directions links for a church (used by the churches map on the homepage).

it('prefers the saved map link, then the pin, for directions', function () {
    $branch = Branch::factory()->make(['map_url' => 'https://maps.app.goo.gl/abc', 'latitude' => 14.3, 'longitude' => 120.9, 'address' => 'x']);
    expect($branch->directionsUrl())->toBe('https://maps.app.goo.gl/abc');

    $branch->map_url = null;
    expect($branch->directionsUrl())->toBe('https://www.google.com/maps/search/?api=1&query=14.3000000,120.9000000');

    $branch->forceFill(['latitude' => null, 'longitude' => null, 'address' => '']);
    expect($branch->directionsUrl())->toBeNull();
});
