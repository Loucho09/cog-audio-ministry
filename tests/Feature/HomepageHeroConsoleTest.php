<?php

/**
 * The hero console's channel cards (spec: brain/Features/homepage-full-improvement.md, console interaction).
 * Every strip is a button with its name, role and help text; the card and LEARN THIS ROLE are rendered once.
 */
function heroConsoleXPath(string $html): DOMXPath
{
    $previous = libxml_use_internal_errors(true);
    $dom = new DOMDocument('1.0', 'UTF-8');
    $dom->loadHTML('<?xml encoding="UTF-8">'.$html);
    libxml_clear_errors();
    libxml_use_internal_errors($previous);

    return new DOMXPath($dom);
}

it('renders a channel button for each named strip, with its role and help text', function () {
    $html = $this->get('/')->assertOk()->getContent();
    $xpath = heroConsoleXPath($html);
    $root = '//section[@aria-labelledby="hero-title"]//*[@data-hero-console]';

    $roles = [
        'PASTOR' => 'sound',
        'WL 1' => 'sound',
        'WL 2' => 'sound',
        'CHOIR' => 'sound',
        'KEYS' => 'sound',
        'AG' => 'sound',
        'BASS' => 'sound',
        'KICK' => 'sound',
        'SNARE' => 'sound',
        'PLAYBK' => 'sound',
        'STREAM' => 'livestream',
    ];

    foreach ($roles as $name => $role) {
        expect($xpath->query($root.'//button[@data-hc-btn][@data-ch-name="'.$name.'"][@data-role="'.$role.'"]')->length)
            ->toBe(1, "Channel {$name} should be a button with role {$role}");
    }

    // Every strip is a button, closed at first, with a name that says the channel number and strip.
    expect($xpath->query($root.'//button[@data-hc-btn][@aria-expanded="false"]')->length)->toBe(20)
        ->and($xpath->query($root.'//button[@data-hc-btn][@aria-controls="hc-card"]')->length)->toBe(20)
        ->and($xpath->query($root.'//button[@data-hc-btn][@data-ch-name="PASTOR"][@aria-label="CH 15 PASTOR"]')->length)->toBe(1)
        ->and($xpath->query($root.'//button[@data-hc-btn][@data-ch-name="PASTOR"][@data-ch-line="Pulpit mic"]')->length)->toBe(1);

    // Only roles from the join form's list (app.js listens for join:open with these keys).
    $allowed = ['sound', 'livestream', 'stage', 'recording', 'not_sure'];
    foreach ($xpath->query($root.'//button[@data-hc-btn]') as $button) {
        expect($allowed)->toContain($button->getAttribute('data-role'));
    }
});

it('renders one channel card (popover, hidden until opened) with the LEARN THIS ROLE link to the join section', function () {
    $html = $this->get('/')->assertOk()->getContent();
    $xpath = heroConsoleXPath($html);
    $root = '//section[@aria-labelledby="hero-title"]//*[@data-hero-console]';

    expect($xpath->query($root.'//*[@data-hc-card][@popover="manual"][@role="group"][@hidden]')->length)->toBe(1)
        ->and($xpath->query($root.'//*[@data-hc-card]//a[@data-card-link][@href="#join"][contains(normalize-space(.),"LEARN THIS ROLE")]')->length)->toBe(1)
        ->and($xpath->query($root.'//*[@data-hc-card]//*[@data-card-ch]')->length)->toBe(1);
});

it('keeps PLAYBK muted and PASTOR selected, and the console free of green, amber and yellow', function () {
    $html = $this->get('/')->assertOk()->getContent();
    $xpath = heroConsoleXPath($html);
    $root = '//section[@aria-labelledby="hero-title"]//*[@data-hero-console]';

    expect($xpath->query($root.'//*[@data-ch][@data-pastor][contains(@class,"is-sel")]//*[contains(@class,"hc-ss")][normalize-space()="PASTOR"]')->length)->toBe(1)
        ->and($xpath->query($root.'//*[@data-ch][@data-muted][contains(@class,"is-mu")]//*[contains(@class,"hc-ss")][normalize-space()="PLAYBK"]')->length)->toBe(1);

    $console = $xpath->query($root)->item(0);
    expect($console)->not->toBeNull();
    $markup = $console->ownerDocument->saveHTML($console);
    expect($markup)->not->toMatch('/(green|emerald|lime|amber|yellow)/i');
});
