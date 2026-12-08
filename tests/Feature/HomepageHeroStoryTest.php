<?php

// Hero markup: the immersive homepage (brain/Features/homepage-immersive.md) replaced the controllable console hero.
// None of the old console, scroll-story, poster or chapter-frame markup may come back; the hero keeps its two CTAs.

beforeEach(fn () => $this->withoutVite());

it('no longer renders the console hero, the chapter panels or the old scene screen, and keeps the CTA row', function () {
    $html = $this->get('/')->assertOk()->getContent();

    expect($html)->not->toContain('data-hero-panel')
        ->and($html)->not->toContain('hero-chapter-line')
        ->and($html)->not->toContain('SCENE 01 — POWER ON')
        ->and($html)->not->toContain('data-hero-screen')
        ->and($html)->not->toContain('hc-onair')
        ->and($html)->not->toContain('data-hero-loader')
        ->and($html)->not->toContain('data-console')
        ->and($html)->not->toContain('data-home-fx')
        ->and($html)->toContain('class="imm-hero-dock"')
        ->and($html)->toContain('data-hero-join')
        ->and($html)->toContain('<span>Join the team</span>')
        ->and($html)->toContain('>Service times</a>');
});

it('no longer renders the poster pictures or chapter frames', function () {
    $html = $this->get('/')->assertOk()->getContent();

    expect($html)->not->toContain('data-hero-poster')
        ->and($html)->not->toContain('data-hero-frame')
        ->and($html)->not->toContain('hero-console-1600')
        ->and($html)->not->toContain('hero-ch1');
});
