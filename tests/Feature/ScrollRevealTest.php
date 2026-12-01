<?php

use App\Models\Branch;
use App\Models\User;

beforeEach(function () {
    $this->withoutVite();
});

it('marks the homepage sections for scroll reveal', function () {
    $html = $this->get('/')->assertOk()->getContent();

    // Other sections get their own GSAP entrances (data-fx hooks); only About uses the shared reveal.
    expect($html)->toMatch('/<section[^>]*id="about"[^>]*data-reveal/')
        // The join section is deliberately not revealed: its phone sheet is position: fixed (a transform would break it).
        ->and($html)->not->toMatch('/<section[^>]*id="join"[^>]*data-reveal/')
        ->and(substr_count($html, 'data-reveal'))->toBeGreaterThanOrEqual(1);
});

it('never reveal-animates the hero (above the fold)', function () {
    $html = $this->get('/')->assertOk()->getContent();

    preg_match('/<section[^>]*aria-labelledby="hero-title"[^>]*>/', $html, $matches);

    expect($matches)->toHaveCount(1)
        ->and($matches[0])->not->toContain('data-reveal');
});

it('marks the member dashboard cards for scroll reveal', function () {
    // A plain member (no admin role) sees 9 sections on the dashboard (to-do, announcements, borrowed gear, duties, training, covers, availability, services, branch).
    $branch = Branch::factory()->create();
    $member = User::factory()->member($branch)->create();
    expect($member->hasRole('member'))->toBeTrue()->and($member->hasRole(['branch-admin', 'super-admin']))->toBeFalse();

    $html = $this->actingAs($member)
        ->get('/dashboard')
        ->assertOk()
        ->getContent();

    expect(substr_count($html, '<section data-reveal'))->toBeGreaterThanOrEqual(9)
        ->and($html)->toContain('data-reveal-delay="80"');
});

it('keeps one polite live region for loading announcements on the public and member layouts', function () {
    $home = $this->get('/')->assertOk()->getContent();
    $dashboard = $this->actingAs(User::factory()->member(Branch::factory()->create())->create())
        ->get('/dashboard')
        ->assertOk()
        ->getContent();

    expect(substr_count($home, 'data-live-region'))->toBe(1)
        ->and(substr_count($dashboard, 'data-live-region'))->toBe(1);
});
