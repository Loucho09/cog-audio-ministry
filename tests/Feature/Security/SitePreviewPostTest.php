<?php

use App\Models\Branch;
use App\Models\User;
use App\Support\SitePreview;

// Security hardening batch 2: starting "View homepage as visitor" is a POST, so a cross-site link cannot start it.
beforeEach(function () {
    $this->branch = Branch::factory()->create();
    $this->admin = User::factory()->branchAdmin($this->branch)->create();
});

it('does not start the preview with a GET', function () {
    $this->actingAs($this->admin)->get('/admin/preview-site')->assertStatus(405);

    expect(session()->has(SitePreview::SESSION_KEY))->toBeFalse();
});

it('starts the preview with a POST for an admin', function () {
    $this->actingAs($this->admin)
        ->post(route('site-preview.start'))
        ->assertRedirect(route('home'))
        ->assertSessionHas(SitePreview::SESSION_KEY);
});

it('still blocks members and guests', function () {
    $this->post(route('site-preview.start'))->assertRedirect(route('login'));

    $this->actingAs(User::factory()->member($this->branch)->create())
        ->post(route('site-preview.start'))
        ->assertForbidden();

    expect(session()->has(SitePreview::SESSION_KEY))->toBeFalse();
});

it('renders the admin link as a form that posts with a CSRF token', function () {
    $html = $this->actingAs($this->admin)->get(route('dashboard'))->assertOk()->getContent();

    expect($html)->toMatch('#<form[^>]+method="POST"[^>]+action="'.preg_quote(route('site-preview.start'), '#').'"#')
        ->and($html)->not->toContain('href="'.route('site-preview.start').'"');
});
