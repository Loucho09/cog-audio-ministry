<?php

use Illuminate\Support\Facades\Blade;

it('lists every way to serve as a row with apply and share', function () {
    $roles = require resource_path('views/components/join/role-meta.php');

    $html = $this->get(route('serve'))->assertOk()->getContent();

    foreach ($roles as $key => $role) {
        expect(preg_match('#<li[^>]*data-serve-role="'.$key.'".*?</li>#s', $html, $row))->toBe(1);
        expect($row[0])->toContain(e($role['title']))
            ->toContain('href="'.e(route('join.create', ['role' => $key])).'"')
            ->toContain('x-on:click="share()"');
        // Each control is named by itself plus the role heading ("Apply Livestream"), not just "Apply".
        expect($row[0])->toContain('id="title-'.$key.'"')
            ->toContain('id="apply-'.$key.'" aria-labelledby="apply-'.$key.' title-'.$key.'"')
            ->toContain('id="share-'.$key.'" aria-labelledby="share-'.$key.' title-'.$key.'"');
    }

    expect(substr_count(strtolower($html), 'no experience needed'))->toBe(1)
        ->and(substr_count($html, '<h1'))->toBe(1);
});

it('renders a page opening with an optional verse and aside', function () {
    $html = Blade::render('<x-immersive.page-head kicker="K" title="T" :verse="$verse"><x-slot:aside>Side</x-slot:aside></x-immersive.page-head>', [
        'verse' => ['text' => 'Sample verse', 'reference' => 'Ref 1:1'],
    ]);

    expect($html)->toContain('Sample verse')->toContain('Ref 1:1')->toContain('Side')
        ->and(substr_count($html, '<h1'))->toBe(1);
});

it('shows the privacy and terms drafts marked for review', function (string $route, string $heading) {
    $this->get(route($route))->assertOk()
        ->assertSee($heading)
        ->assertSee("Draft for the Audio Head's review", false);
})->with([
    'privacy' => ['privacy', 'Privacy notice'],
    'terms' => ['terms', 'Terms of use'],
]);

it('links privacy and terms from the join form', function () {
    $this->get(route('join.create'))->assertOk()
        ->assertSee(route('privacy'), false)
        ->assertSee(route('terms'), false);
});

it('lists the new pages in the sitemap and footer', function () {
    $sitemap = $this->get('/sitemap.xml')->getContent();

    expect($sitemap)->toContain('<loc>'.route('serve').'</loc>')
        ->toContain('<loc>'.route('privacy').'</loc>')
        ->toContain('<loc>'.route('terms').'</loc>');

    $this->get(route('serve'))->assertSee(route('privacy'), false);
    $this->get('/')->assertSee(route('serve'), false);
});

it('gives legal pages a table of contents', function (string $route) {
    $page = new DOMDocument;
    @$page->loadHTML($this->get(route($route))->assertOk()->getContent());
    $xpath = new DOMXPath($page);

    $headings = $xpath->query('//main//h2[@id]');
    expect($headings->length)->toBeGreaterThan(0)
        ->and($xpath->query('//main//h2')->length)->toBe($headings->length);

    foreach ($headings as $heading) {
        $links = $xpath->query('//nav[@aria-label="On this page"]//a[@href="#'.$heading->getAttribute('id').'"]');

        expect($links->length)->toBeGreaterThan(0)
            ->and(trim($links->item(0)->textContent))->toBe(trim($heading->textContent));
    }
})->with(['privacy', 'terms']);

it('announces a copied share link to screen readers', function () {
    $this->get(route('serve'))->assertSee('<span class="sr-only" role="status" x-text="copied ? \'Link copied\' : \'\'"></span>', false);
});
