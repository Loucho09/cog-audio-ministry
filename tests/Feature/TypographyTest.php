<?php

it('self-hosts the Schibsted Grotesk, JetBrains Mono, Montserrat 800 and Allison fonts and preloads the first-screen ones', function () {
    $this->get('/')->assertOk()
        ->assertSee('rel="preload"', false)
        ->assertSee('fonts/ministry/montserrat-latin-800-normal.woff2', false)
        ->assertSee('fonts/ministry/allison-latin-400-normal.woff2', false)
        ->assertDontSee('fonts.bunny.net', false)
        ->assertDontSee('mrs-saint-delafield', false)
        ->assertDontSee('family=inter', false);

    foreach (['schibsted-grotesk-latin-400', 'schibsted-grotesk-latin-500', 'schibsted-grotesk-latin-600', 'schibsted-grotesk-latin-700', 'schibsted-grotesk-latin-800', 'jetbrains-mono-latin-400', 'jetbrains-mono-latin-500', 'montserrat-latin-800', 'allison-latin-400'] as $file) {
        expect(public_path("fonts/ministry/{$file}-normal.woff2"))->toBeFile();
    }
});

it('keeps the hero h1 as plain text and the script wordmark aria-hidden', function () {
    $dom = new DOMDocument;
    @$dom->loadHTML($this->get('/')->assertOk()->getContent());
    $xpath = new DOMXPath($dom);

    $h1 = $xpath->query('//h1[@id="hero-title"]')->item(0);

    expect(trim($h1->textContent))->toBe(config('ministry.name'))
        ->and($xpath->query('//h1[@id="hero-title"]//*')->length)->toBe(0)
        ->and($xpath->query('//*[contains(@class, "font-script")]')->length)->toBe(1)
        ->and($xpath->query('//*[@aria-hidden="true"]//*[contains(@class, "font-script")]')->length)->toBe(1);
});
