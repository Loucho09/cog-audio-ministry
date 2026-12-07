<?php

// Hero markup: the immersive light hero (brain/Features/homepage-immersive.md) keeps the old scroll story, console
// screen, poster and chapter frames gone.

beforeEach(fn () => $this->withoutVite());

it('no longer renders the chapter panels or the old scene screen, and keeps the dock and CTA row', function () {
    $html = $this->get('/')->assertOk()->getContent();

    expect($html)->not->toContain('data-hero-panel')
        ->and($html)->not->toContain('hero-chapter-line')
        ->and($html)->not->toContain('SCENE 01 — POWER ON')
        ->and($html)->not->toContain('data-hero-screen')
        ->and($html)->not->toContain('hc-onair')
        ->and($html)->not->toContain('data-hero-loader')
        ->and($html)->toContain('data-hero-dock')
        ->and(substr_count($html, 'data-hero-cta'))->toBe(1)
        ->and($html)->toContain('CH 01 — About');
});

it('no longer renders the poster pictures or chapter frames', function () {
    $html = $this->get('/')->assertOk()->getContent();

    expect($html)->not->toContain('data-hero-poster')
        ->and($html)->not->toContain('data-hero-frame')
        ->and($html)->not->toContain('hero-console-1600')
        ->and($html)->not->toContain('hero-ch1');
});
