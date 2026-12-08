<?php

use App\Models\Branch;

// Closing the apply sheet with answers: in-sheet "Leave for now?" box, "Draft saved" toast, "Welcome back" strip
// (resources/js/join-form.js, components/join/form + scope). The browser behaviour is checked in tests/e2e/join_modal.py.

beforeEach(function () {
    $this->withoutVite();
    Branch::factory()->create(['name' => 'COG Dasmariñas', 'slug' => 'dasma', 'is_main' => true]);
});

it('renders the leave box, the draft toast and the welcome back strip on the homepage', function () {
    $html = $this->get('/')->assertOk()->getContent();

    expect($html)
        ->toContain('role="alertdialog"')
        ->toContain('aria-labelledby="join-leave-title"')
        ->toContain('aria-describedby="join-leave-body"')
        ->toContain('Leave for now?')
        ->toContain('Your answers stay saved on this device for 7 days.')
        ->toContain('data-join-leave')
        ->toContain('Keep going')
        ->toContain('data-join-toast')
        ->toContain('Draft saved')
        ->toContain('Step 1 of 3 · kept 7 days')
        ->toContain('data-join-continue')
        ->toContain('aria-live="polite"')
        ->toContain('Welcome back. We kept your answers.')
        ->toContain('Start over');
});

it('no longer uses the native browser confirm', function () {
    $html = $this->get('/')->assertOk()->getContent();
    $script = file_get_contents(resource_path('js/join-form.js'));

    expect($html)->not->toContain('Leave? Your answers are saved.')
        ->and($script)->not->toContain('window.confirm')
        ->and($script)->not->toContain('Leave? Your answers are saved.');
});

it('shows only the welcome back strip on the inline join page', function () {
    $html = $this->get(route('join.create'))->assertOk()->getContent();

    expect($html)
        ->toContain('Welcome back. We kept your answers.')
        ->not->toContain('role="alertdialog"')
        ->not->toContain('data-join-toast');
});
