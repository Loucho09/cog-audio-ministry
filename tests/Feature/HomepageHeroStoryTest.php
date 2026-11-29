<?php

// Hero markup: the chapter panels belong to the desktop scroll story only (not rendered below lg), and the poster and
// chapter frames are gone (the CSS console is the visual on every size).

beforeEach(fn () => $this->withoutVite());

it('renders the chapter panels for the desktop story only (hidden below lg)', function () {
    $html = $this->get('/')->assertOk()->getContent();

    $previous = libxml_use_internal_errors(true);
    $dom = new DOMDocument('1.0', 'UTF-8');
    $dom->loadHTML('<?xml encoding="UTF-8">'.$html);
    libxml_clear_errors();
    libxml_use_internal_errors($previous);
    $xpath = new DOMXPath($dom);

    $hero = '//section[@aria-labelledby="hero-title"]';
    $hiddenBelowLg = 'contains(concat(" ", normalize-space(@class), " "), " hidden ") and contains(@class,"lg:flex")';

    expect($xpath->query($hero.'//*[@data-hero-panel][@aria-hidden="true"]['.$hiddenBelowLg.']')->length)->toBe(4)
        ->and($xpath->query($hero.'//*[@data-hero-panel][contains(@class,"max-lg:opacity-0")]')->length)->toBe(0)
        ->and($xpath->query($hero.'//*[@data-hero-line][contains(@class,"hero-chapter-line")]')->length)->toBe(4)
        ->and($xpath->query($hero.'//*[@data-hero-cta]')->length)->toBe(1);
});

it('labels the hero chapters as scenes, has a dock wrapper and no visible loader', function () {
    $html = $this->get('/')->assertOk()->getContent();

    expect($html)->toContain('SCENE 01 — POWER ON')
        ->and($html)->toContain('SCENE 02 — THE FADER')
        ->and($html)->toContain('SCENE 03 — THE MIX')
        ->and($html)->toContain('SCENE 04 — THE ROOM')
        ->and($html)->not->toContain('CH 04 — The room')
        ->and($html)->not->toContain('data-hero-loader')
        ->and($html)->toContain('data-hero-dock')
        ->and($html)->toContain('CH 01 — About');
});

it('no longer renders the poster pictures or chapter frames', function () {
    $html = $this->get('/')->assertOk()->getContent();

    expect($html)->not->toContain('data-hero-poster')
        ->and($html)->not->toContain('data-hero-frame')
        ->and($html)->not->toContain('hero-console-1600')
        ->and($html)->not->toContain('hero-ch1');
});

it('renders the CSS console as the hero visual: decorative, PASTOR present, no green or amber', function () {
    $html = $this->get('/')->assertOk()->getContent();

    $previous = libxml_use_internal_errors(true);
    $dom = new DOMDocument('1.0', 'UTF-8');
    $dom->loadHTML('<?xml encoding="UTF-8">'.$html);
    libxml_clear_errors();
    libxml_use_internal_errors($previous);
    $xpath = new DOMXPath($dom);

    $console = '//section[@aria-labelledby="hero-title"]//*[@data-hero-console]';

    // The console is not hidden as a whole (its channel buttons are focusable); each strip's decorative face is.
    expect($xpath->query($console.'[@aria-hidden]')->length)->toBe(0)
        ->and($xpath->query($console.'//*[contains(@class,"hc-face")][@aria-hidden="true"]')->length)->toBe(20)
        ->and($xpath->query($console.'//*[@data-ch]')->length)->toBe(20)
        ->and($xpath->query($console.'//*[@data-ch][@data-pastor]//*[contains(@class,"hc-ss")][normalize-space()="PASTOR"]')->length)->toBe(1)
        ->and($xpath->query($console.'//*[@data-ch][@data-muted]//*[contains(@class,"hc-ss")][normalize-space()="PLAYBK"]')->length)->toBe(1)
        ->and($xpath->query($console.'//*[@data-ch][@data-tier="0"]')->length)->toBe(6)
        ->and($xpath->evaluate('string('.$console.'//*[contains(@class,"hc-scr")])'))->toContain('SCENE 03')->toContain('ON AIR')->toContain('MAIN L/R');

    $markup = $dom->saveHTML($xpath->query($console)->item(0));
    expect($markup)->not->toMatch('/(green|emerald|lime|amber|yellow)/i');

    // The console CSS block (hero scrims to the Join us button) uses no green, lime, emerald, amber or yellow.
    $css = strtolower(file_get_contents(resource_path('css/app.css')));
    $start = strpos($css, '/* hero scrims');
    $block = substr($css, $start, strpos($css, '/* join us (hero only)') - $start);
    expect($block)->not->toBeEmpty()
        ->and($block)->not->toMatch('/green|emerald|lime|amber|yellow/')
        ->and($css)->not->toContain('#22c55e')
        ->and($css)->not->toContain('#10b981')
        ->and($css)->not->toContain('#f59e0b');
});

it('shows SUNDAY SERVICE on the console scene screen when there is no schedule', function () {
    $html = $this->get('/')->assertOk()->getContent();

    expect($html)->toMatch('/SCENE 03<\/span>\s*<span data-hero-screen>SUNDAY SERVICE<\/span>\s*<span class="hc-onair">/');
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
