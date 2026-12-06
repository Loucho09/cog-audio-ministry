<?php

use App\Models\Branch;
use App\Models\User;
use App\Support\HomeRedirect;

// Security hardening batch 2: the "back to where you were" URL after login must be on this site.
beforeEach(function () {
    $this->member = User::factory()->member(Branch::factory()->create())->create();
});

it('falls back to home for an off-site intended URL', function (string $url) {
    session()->put('url.intended', $url);

    expect(HomeRedirect::intended($this->member)->getTargetUrl())->toBe(route('dashboard'));
})->with([
    'other site' => 'https://evil.example/dashboard',
    'protocol relative' => '//evil.example/dashboard',
    'backslash' => '/\\evil.example',
    'javascript' => 'javascript:alert(1)',
]);

it('keeps a same-site intended URL', function () {
    session()->put('url.intended', route('notifications.index'));

    expect(HomeRedirect::intended($this->member)->getTargetUrl())->toBe(route('notifications.index'));
});
