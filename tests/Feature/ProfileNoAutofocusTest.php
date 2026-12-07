<?php

use App\Models\Branch;
use App\Models\User;

// Backlog 2026-12-08: autofocus on the Name field opened the phone keyboard on page load.
it('does not autofocus the name field on the profile page', function () {
    $user = User::factory()->member(Branch::factory()->create())->create();

    $html = $this->actingAs($user)->get(route('profile.edit'))->assertOk()->getContent();

    expect($html)->toContain('id="name"')
        ->and(preg_match('/<input[^>]*id="name"[^>]*>/', $html, $m))->toBe(1)
        ->and($m[0])->not->toContain('autofocus');
});
