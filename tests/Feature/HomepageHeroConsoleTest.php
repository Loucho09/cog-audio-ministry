<?php

/**
 * The controllable hero console shell (spec: brain/Features/hero-controllable-console.md). The 16 channel strips are
 * rendered by resources/js/console from its config; the server renders the controls around them: layer pill, scene
 * buttons, speaker pill, EQ card with LEARN THIS ROLE, challenge, feedback warning and the aria-live status line.
 */
beforeEach(fn () => $this->withoutVite());

function heroConsoleXPath(string $html): DOMXPath
{
    $previous = libxml_use_internal_errors(true);
    $dom = new DOMDocument('1.0', 'UTF-8');
    $dom->loadHTML('<?xml encoding="UTF-8">'.$html);
    libxml_clear_errors();
    libxml_use_internal_errors($previous);

    return new DOMXPath($dom);
}

const HERO_CONSOLE = '//section[@aria-labelledby="hero-title"]//*[@data-hero-console][@data-console]';

it('renders one console root in the hero, labelled as a group and not hidden from assistive tech', function () {
    $xpath = heroConsoleXPath($this->get('/')->assertOk()->getContent());

    expect($xpath->query(HERO_CONSOLE)->length)->toBe(1)
        ->and($xpath->query(HERO_CONSOLE.'[@role="group"][@aria-label]')->length)->toBe(1)
        ->and($xpath->query(HERO_CONSOLE.'[@aria-hidden]')->length)->toBe(0)
        ->and($xpath->query(HERO_CONSOLE.'//*[@data-cx-plane]//*[@data-cx-bank]')->length)->toBe(1)
        ->and($xpath->query(HERO_CONSOLE.'//*[@data-cx-plane]//*[@data-cx-master]')->length)->toBe(1);
});

it('renders the layer pill (1–8 and 9–16) and the four scene buttons, WORSHIP recalled first', function () {
    $xpath = heroConsoleXPath($this->get('/')->assertOk()->getContent());

    expect($xpath->query(HERO_CONSOLE.'//button[@data-cx-layer="0"][@aria-pressed="true"][normalize-space()="1–8"]')->length)->toBe(1)
        ->and($xpath->query(HERO_CONSOLE.'//button[@data-cx-layer="1"][@aria-pressed="false"][normalize-space()="9–16"]')->length)->toBe(1);

    $scenes = [];
    foreach ($xpath->query(HERO_CONSOLE.'//button[@data-cx-scene]') as $button) {
        $scenes[] = $button->getAttribute('data-cx-scene');
    }
    expect($scenes)->toBe(['WORSHIP', 'MESSAGE', 'PRAYER', 'ALTAR CALL'])
        ->and($xpath->query(HERO_CONSOLE.'//button[@data-cx-scene="WORSHIP"][@aria-pressed="true"]')->length)->toBe(1)
        ->and($xpath->query(HERO_CONSOLE.'//button[@data-cx-scene][@aria-pressed="true"]')->length)->toBe(1)
        ->and(trim($xpath->evaluate('string('.HERO_CONSOLE.'//*[@data-cx-readout])')))->toBe('SCENE 01 · WORSHIP');
});

it('renders the speaker pill off by default (no sound before a tap)', function () {
    $xpath = heroConsoleXPath($this->get('/')->assertOk()->getContent());

    expect($xpath->query(HERO_CONSOLE.'//button[@data-cx-speaker][@aria-pressed="false"][@aria-label]')->length)->toBe(1)
        ->and(trim($xpath->evaluate('string('.HERO_CONSOLE.'//*[@data-cx-speaker-label])')))->toBe('HEAR IT');
});

it('renders one EQ card (hidden until a channel is tapped) with LOW/MID/HIGH knobs and LEARN THIS ROLE to the join section', function () {
    $xpath = heroConsoleXPath($this->get('/')->assertOk()->getContent());
    $card = HERO_CONSOLE.'//*[@id="cx-card"][@data-cx-card][@role="group"][@hidden]';

    expect($xpath->query($card)->length)->toBe(1)
        ->and($xpath->query($card.'//*[@data-cx-card-close][@aria-label="Close"]')->length)->toBe(1)
        ->and($xpath->query($card.'//*[@data-cx-band][@role="slider"][@tabindex="0"]')->length)->toBe(3)
        ->and($xpath->query($card.'//*[local-name()="svg"]//*[@data-cx-eq-line]')->length)->toBe(1)
        ->and($xpath->query($card.'//a[@data-cx-learn][@href="#join"][@data-role="sound"][contains(normalize-space(.),"LEARN THIS ROLE")]')->length)->toBe(1);
});

it('renders the challenge, the feedback warning, the success toast and a polite live status line', function () {
    $xpath = heroConsoleXPath($this->get('/')->assertOk()->getContent());

    // The challenge pill sits in the CTA row (next to the volunteers chip), never inside the console.
    expect(trim($xpath->evaluate('string(//*[@data-cx-challenge])')))->toBe('CHALLENGE · Make the pastor clear')
        ->and($xpath->query(HERO_CONSOLE.'//*[@data-cx-challenge]')->length)->toBe(0)
        ->and($xpath->query('//*[@data-cx-challenge]/parent::*/a[@href="#join"][contains(.,"Volunteers needed")]')->length)->toBe(1)
        ->and($xpath->query(HERO_CONSOLE.'//*[@data-cx-warn][@aria-hidden="true"][contains(.,"BRING PASTOR DOWN")]')->length)->toBe(1)
        ->and($xpath->query(HERO_CONSOLE.'//a[@data-cx-toast][@href="#join"][@hidden][contains(.,"JOIN US")]')->length)->toBe(1)
        ->and($xpath->query(HERO_CONSOLE.'//*[@data-cx-status][@role="status"][@aria-live="polite"]')->length)->toBe(1);
});

it('keeps the 16 channels and their join roles in the console config (STREAM is livestream, the rest sound)', function () {
    $config = file_get_contents(resource_path('js/console/config.js'));
    preg_match_all("/\['([A-Z0-9 ]+)', '[^']+', '[^']+', '([a-z_]+)'\]/", $config, $m);

    expect($m[1])->toBe(['KICK', 'SNARE', 'BASS', 'AG', 'KEYS', 'PASTOR', 'WL 1', 'WL 2', 'CHOIR L', 'CHOIR R', 'EG', 'PAD', 'PLAYBK', 'HOST', 'STREAM', 'FX'])
        ->and(array_combine($m[1], $m[2])['STREAM'])->toBe('livestream')
        ->and(array_unique(array_values(array_diff_key(array_combine($m[1], $m[2]), ['STREAM' => 0]))))->toBe(['sound']);
});

it('keeps green out of the console (amber SOLO and red MUTE/CLIP are the scoped hero exception)', function () {
    $xpath = heroConsoleXPath($this->get('/')->assertOk()->getContent());
    $console = $xpath->query(HERO_CONSOLE)->item(0);
    $markup = $console->ownerDocument->saveHTML($console);

    $css = strtolower(file_get_contents(resource_path('css/console.css')));

    expect($markup)->not->toMatch('/(green|emerald|lime)/i')
        ->and($css)->not->toMatch('/green|emerald|lime|#22c55e|#10b981/');
});
