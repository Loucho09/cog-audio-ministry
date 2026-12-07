<?php

use App\Models\Branch;
use App\Models\User;

// Step 4 UI consistency: on/off switches are never pure white in dark (navy) mode;
// the admin skip link uses the one radius.

beforeEach(function () {
    $this->branch = Branch::factory()->create();
});

// V14 mix: the switches are the shared x-toggle-row; its knob is the surface token (navy in dark mode, never pure white).
it('draws the settings and profile switch knobs with the surface token, never pure white', function (string $route) {
    $html = $this->actingAs(User::factory()->member($this->branch)->create())->get(route($route))->assertOk()->getContent();

    preg_match_all('/<span aria-hidden="true" class="absolute left-1 top-1[^"]*"/', $html, $knobs);

    expect($html)->toContain('data-toggle-row');
    expect($knobs[0])->not->toBeEmpty();
    foreach ($knobs[0] as $knob) {
        expect($knob)->toContain('bg-surface')->not->toContain('bg-white');
    }
})->with(['settings.edit', 'profile.edit']);

it('gives the admin skip link the console radius', function () {
    $html = $this->actingAs(User::factory()->branchAdmin($this->branch)->create())->get(route('dashboard'))->assertOk()->getContent();

    expect($html)->toContain('focus:rounded-console')->not->toContain('focus:rounded-md');
});
