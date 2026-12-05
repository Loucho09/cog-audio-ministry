<?php

use App\Models\Branch;
use App\Models\User;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

test('notification write routes and site preview routes have their own rate limit', function (string $name, string $throttle) {
    expect(Route::getRoutes()->getByName($name)->gatherMiddleware())->toContain($throttle);
})->with([
    ['notifications.read', 'throttle:30,1,notices'],
    ['notifications.read-all', 'throttle:30,1,notices'],
    ['site-preview.start', 'throttle:30,1,site-preview'],
    ['site-preview.exit', 'throttle:30,1,site-preview'],
]);

test('marking notifications read is blocked after 30 tries a minute', function () {
    $user = User::factory()->member(Branch::factory()->create())->create();

    for ($i = 0; $i < 30; $i++) {
        $this->actingAs($user)->post(route('notifications.read-all'))->assertRedirect();
    }

    $this->actingAs($user)->post(route('notifications.read-all'))->assertStatus(429);
});

test('the notifications limit does not use up the settings limit', function () {
    $user = User::factory()->member(Branch::factory()->create())->create();

    for ($i = 0; $i < 30; $i++) {
        $this->actingAs($user)->post(route('notifications.read', Str::uuid()));
    }

    expect($this->actingAs($user)->patch(route('settings.update'), [])->status())->not->toBe(429);
});
