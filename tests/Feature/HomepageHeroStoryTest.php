<?php

// Hero markup: the controllable console replaced the desktop scroll story (no chapter panels, no scene screen); the
// poster and chapter frames stay gone.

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

it('hides the 3D stage below lg, so the canvas never runs in the phone and tablet layout', function () {
    $html = $this->get('/')->assertOk()->getContent();

    $previous = libxml_use_internal_errors(true);
    $dom = new DOMDocument('1.0', 'UTF-8');
    $dom->loadHTML('<?xml encoding="UTF-8">'.$html);
    libxml_clear_errors();
    libxml_use_internal_errors($previous);
    $xpath = new DOMXPath($dom);

    expect($xpath->query('//*[@data-hero-stage][contains(concat(" ", normalize-space(@class), " "), " hidden ")][contains(@class,"lg:block")]')->length)->toBe(1);
});
