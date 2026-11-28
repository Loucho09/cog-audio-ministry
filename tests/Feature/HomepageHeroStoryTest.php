<?php

// Hero story markup (mobile chapters and frames): the chapter panels are in the copy block below lg (opacity is set
// by the story, hero.js), and the chapter frames are fetched by script after load, never by the markup.

beforeEach(fn () => $this->withoutVite());

it('keeps the chapter panels in the copy block below lg, hidden until the story fades them in', function () {
    $html = $this->get('/')->assertOk()->getContent();

    $previous = libxml_use_internal_errors(true);
    $dom = new DOMDocument('1.0', 'UTF-8');
    $dom->loadHTML('<?xml encoding="UTF-8">'.$html);
    libxml_clear_errors();
    libxml_use_internal_errors($previous);
    $xpath = new DOMXPath($dom);

    $hero = '//section[@aria-labelledby="hero-title"]';

    expect($xpath->query($hero.'//*[@data-hero-panel][@aria-hidden="true"][contains(@class,"max-lg:opacity-0")]')->length)->toBe(4)
        ->and($xpath->query($hero.'//*[@data-hero-panel][contains(concat(" ", normalize-space(@class), " "), " hidden ")]')->length)->toBe(0)
        ->and($xpath->query($hero.'//*[@data-hero-line][contains(@class,"hero-chapter-line")]')->length)->toBe(4);
});

it('ships the four chapter frames and only fetches them by script (no src in the markup)', function () {
    foreach (range(1, 4) as $frame) {
        expect(file_exists(public_path("images/hero-ch{$frame}.webp")))->toBeTrue()
            ->and(file_exists(public_path("images/hero-ch{$frame}-light.webp")))->toBeTrue();
    }

    $html = $this->get('/')->assertOk()->getContent();

    expect($html)->toContain('data-hero-frames')
        ->and(preg_match_all('/\sdata-hero-frame[\s>]/', $html))->toBe(4)
        ->and($html)->toContain('data-src="'.asset('images/hero-ch1.webp').'"')
        ->and($html)->toContain('data-src="'.asset('images/hero-ch4.webp').'"')
        ->and($html)->toContain('data-src-light="'.asset('images/hero-ch1-light.webp').'"')
        ->and($html)->toContain('data-src-light="'.asset('images/hero-ch4-light.webp').'"')
        ->and(preg_match_all('/<img[^>]*data-hero-frame[^>]*\ssrc=/', $html))->toBe(0);
});
