<?php

use App\Models\Branch;
use App\Models\User;

// Step 4 UI consistency: on/off switches are flat and never pure white in dark (navy) mode;
// the admin skip link uses the one radius.

beforeEach(function () {
    $this->branch = Branch::factory()->create();
});

it('draws the settings and profile switch knobs flat, with a dark-mode ink colour', function (string $route) {
    $html = $this->actingAs(User::factory()->member($this->branch)->create())->get(route($route))->assertOk()->getContent();

    preg_match_all('/<span aria-hidden="true" class="pointer-events-none absolute left-0\.5 top-0\.5[^"]*"/', $html, $knobs);

    expect($knobs[0])->not->toBeEmpty();
    foreach ($knobs[0] as $knob) {
        expect($knob)->toContain('dark:bg-text')->not->toContain(' shadow');
    }
})->with(['settings.edit', 'profile.edit']);

it('gives the admin skip link the console radius', function () {
    $html = $this->actingAs(User::factory()->branchAdmin($this->branch)->create())->get(route('dashboard'))->assertOk()->getContent();

    expect($html)->toContain('focus:rounded-console')->not->toContain('focus:rounded-md');
});
