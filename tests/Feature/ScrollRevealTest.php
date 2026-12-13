<?php

use App\Models\Branch;
use App\Models\User;

beforeEach(function () {
    $this->withoutVite();
});

it('reveals the homepage chapters with the immersive panel reveal, not the shared data-reveal', function () {
    $html = $this->get('/')->assertOk()->getContent();

    // resources/js/immersive/index.js fades each chapter's panel in (and never with reduced motion or without JS).
    expect($html)->toMatch('/<section[^>]*id="about"[^>]*data-chapter/')
        ->and($html)->not->toMatch('/<section[^>]*id="join"[^>]*data-reveal/')
        ->and($html)->not->toContain('data-reveal');
});

it('never reveal-animates the hero (above the fold)', function () {
    $html = $this->get('/')->assertOk()->getContent();

    preg_match('/<section[^>]*aria-labelledby="hero-title"[^>]*>/', $html, $matches);

    expect($matches)->toHaveCount(1)
        ->and($matches[0])->not->toContain('data-reveal');
});

it('marks the member cards for scroll reveal', function () {
    // A plain member (no admin role) sees reveal sections on the member pages in the menu (duties, week, services, availability, branch).
    $branch = Branch::factory()->create();
    $member = User::factory()->member($branch)->create();
    expect($member->hasRole('member'))->toBeTrue()->and($member->hasRole(['branch-admin', 'super-admin']))->toBeFalse();

    $this->actingAs($member);
    $html = collect(['duties', 'days-off', 'branch'])->map(fn (string $page) => $this->get(route('member.page', $page))->assertOk()->getContent())->implode('');

    expect(substr_count($html, '<section data-reveal'))->toBeGreaterThanOrEqual(5)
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
