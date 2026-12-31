<?php

use App\Enums\JoinRole;

// Parses the homepage HTML into a DOMXPath. HTML5 tags (section, picture, source)
// are not known to libxml, but they still parse as elements. Parser warnings are
// captured internally so they do not fail the test.
function homepageXPath(string $html): DOMXPath
{
    $previous = libxml_use_internal_errors(true);

    $dom = new DOMDocument('1.0', 'UTF-8');
    $dom->loadHTML('<?xml encoding="UTF-8">'.$html);

    libxml_clear_errors();
    libxml_use_internal_errors($previous);

    return new DOMXPath($dom);
}

// Normalised text content of the first node matching $query, or null.
function homepageText(DOMXPath $xpath, string $query, ?DOMNode $context = null): ?string
{
    $nodes = $xpath->query($query, $context);

    return $nodes && $nodes->length > 0
        ? trim(preg_replace('/\s+/', ' ', $nodes->item(0)->textContent))
        : null;
}

beforeEach(fn () => $this->withoutVite());

it('renders exactly one h1 with the ministry name in the hero', function () {
    $xpath = homepageXPath($this->get('/')->assertOk()->getContent());

    $h1s = $xpath->query('//h1');

    expect($h1s->length)->toBe(1)
        ->and(homepageText($xpath, '//h1'))->toBe(config('ministry.name'))
        ->and(homepageText($xpath, '//section[@aria-labelledby="hero-title"]//p[contains(@class, "imm-k")]'))->toContain(config('ministry.subheader'))
        ->and(homepageText($xpath, '//section[@aria-labelledby="hero-title"]'))->toContain(config('ministry.tagline'));
});

it('links the hero buttons to the join form (/join fallback) and #services', function () {
    $xpath = homepageXPath($this->get('/')->assertOk()->getContent());

    $hero = '//section[@aria-labelledby="hero-title"]';

    expect($xpath->evaluate("string($hero//a[@data-hero-join]/@href)"))
        ->toBe(route('join.create'))
        ->and($xpath->evaluate("string($hero//a[normalize-space()='Service times']/@href)"))
        ->toBe('#services');
});

it('renders the about section as an anchor target with its heading and the what-we-do section with five roles', function () {
    $xpath = homepageXPath($this->get('/')->assertOk()->getContent());

    $about = $xpath->query('//section[@id="about"][@aria-labelledby="about-title"]');

    expect($about->length)->toBe(1)
        ->and(homepageText($xpath, '//section[@id="about"]//h2'))->toBe('Every service has a crew you never see.')
        ->and($xpath->query('//section[@id="what-we-do"][@aria-labelledby="what-we-do-title"]')->length)->toBe(1)
        ->and($xpath->query('//section[@id="what-we-do"]//h3')->length)->toBe(5);
});

it('opens the join form with the matching role from each role in what we do', function () {
    $xpath = homepageXPath($this->get('/')->assertOk()->getContent());

    $roles = [];
    foreach ($xpath->query('//section[@id="what-we-do"]//li/a') as $link) {
        $key = $link->getAttribute('data-role');
        $roles[trim($xpath->evaluate('string(.//h3)', $link))] = $key;

        // Without JavaScript the link goes to the full apply page with the role picked.
        expect($link->getAttribute('href'))->toBe(route('join.create', ['role' => $key]))
            ->and(JoinRole::tryFrom($key))->not->toBeNull();
    }

    expect($roles)->toBe([
        'Stage' => 'stage',
        'Front of House' => 'sound',
        'Monitors' => 'sound',
        'Livestream' => 'livestream',
        'Recording' => 'recording',
    ])->and($xpath->query('//section[@id="what-we-do"]//a[@href="'.route('join.create').'"]')->length)->toBe(1);
});

it('shows the vision and mission placeholders in the about section when the config text is empty', function () {
    config(['ministry.vision' => null, 'ministry.mission' => null]);

    $xpath = homepageXPath($this->get('/')->assertOk()->getContent());

    $placeholders = $xpath->query('//section[@id="about"]//p[normalize-space()="Coming soon"]');

    expect(homepageText($xpath, '//section[@id="about"]//h3[@id="vision-title"]'))->toBe('Our Vision')
        ->and(homepageText($xpath, '//section[@id="about"]//h3[@id="mission-title"]'))->toBe('Our Mission')
        ->and($placeholders->length)->toBe(2);
});

it('renders the hero decorative shapes without blur-3xl', function () {
    $html = $this->get('/')->assertOk()->getContent();

    expect($html)->not->toContain('blur-3xl');
});

it('shows the hero verse and its reference in the hero', function () {
    $xpath = homepageXPath($this->get('/')->assertOk()->getContent());

    $figure = '//section[@aria-labelledby="hero-title"]//figure';

    expect(homepageText($xpath, $figure.'//blockquote'))->toContain(config('ministry.hero_verse.text'))
        ->and(homepageText($xpath, $figure.'//figcaption'))->toBe(config('ministry.hero_verse.reference'));
});

it('hides the hero verse when no verse text is set', function () {
    config(['ministry.hero_verse.text' => null]);

    $xpath = homepageXPath($this->get('/')->assertOk()->getContent());

    expect($xpath->query('//section[@aria-labelledby="hero-title"]//figure')->length)->toBe(0);
});

it('shows the verse without a caption when no reference is set', function () {
    config(['ministry.hero_verse.reference' => null]);

    $xpath = homepageXPath($this->get('/')->assertOk()->getContent());

    $figure = '//section[@aria-labelledby="hero-title"]//figure';

    expect($xpath->query($figure)->length)->toBe(1)
        ->and($xpath->query($figure.'//figcaption')->length)->toBe(0);
});

it('hides every section backdrop from assistive technology', function () {
    $xpath = homepageXPath($this->get('/')->assertOk()->getContent());

    // Our variants only; Tailwind's own backdrop-blur-* utilities are not decorative layers.
    $backdrops = $xpath->query('//*[contains(concat(" ", normalize-space(@class), " "), " backdrop-") and not(contains(@class, "backdrop-blur"))]/parent::*');

    // The redesigned sections use none; if one is ever added it must be hidden from assistive technology.
    foreach ($backdrops as $backdrop) {
        expect($backdrop->getAttribute('aria-hidden'))->toBe('true');
    }
});

it('renders every homepage chapter in the story order with its chapter label', function () {
    $xpath = homepageXPath($this->get('/')->assertOk()->getContent());

    $ids = [];
    foreach ($xpath->query('//main//section[@id]') as $section) {
        $ids[] = $section->getAttribute('id');
    }

    // Notices (no public notices here) and Team (flag off by default) are not in this list.
    expect($ids)->toBe(['top', 'cog', 'about', 'churches', 'services', 'hearing', 'what-we-do', 'gallery', 'praise', 'join', 'contact']);

    foreach (['01 · About', '02 · Our churches', '03 · Services', '04 · Faith comes from hearing', '05 · What we do', '06 · Gallery', '07 · Why we do it', '08 · Join', '09 · Contact'] as $label) {
        expect($xpath->evaluate('count(//main//span[normalize-space()="'.$label.'"])'))->toBe(1.0);
    }

    // Retired section markup is gone from the homepage.
    expect($xpath->query('//*[@id="impact" or @id="updates"]')->length)->toBe(0);

    // The word band under the hero is decorative.
    expect($xpath->query('//*[contains(@class, "imm-mq")][@aria-hidden="true"]//*[@data-imm-marquee]')->length)->toBe(1);
});
