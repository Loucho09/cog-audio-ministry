<?php

it('serves a sitemap of public pages only', function () {
    $response = $this->get('/sitemap.xml');

    $response->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8');
    expect($response->getContent())
        ->toContain('<loc>'.route('home').'</loc>')
        ->toContain('<loc>'.route('join.create').'</loc>')
        ->not->toContain('/admin')
        ->not->toContain('/dashboard')
        ->not->toContain('/dev');
});

it('blocks all crawlers outside production', function () {
    $this->get('/robots.txt')->assertOk()->assertSee('Disallow: /', false)->assertDontSee('Sitemap:');
});

it('allows crawling in production but hides member areas and links the sitemap', function () {
    app()->detectEnvironment(fn () => 'production');

    $body = $this->get('/robots.txt')->getContent();

    expect($body)->toContain('Disallow: /admin')
        ->toContain('Disallow: /dashboard')
        ->toContain('Sitemap: '.route('sitemap'))
        ->not->toContain("Disallow: /\n");
});

it('has canonical, description and social tags on the homepage', function () {
    $this->get('/')->assertOk()
        ->assertSee('<link rel="canonical"', false)
        ->assertSee('<meta name="description"', false)
        ->assertSee('<meta property="og:url"', false)
        ->assertSee('<meta property="og:image"', false)
        ->assertSee('<meta name="twitter:card"', false);
});

it('sets no cookies on sitemap and robots', function () {
    $this->get('/sitemap.xml')->assertOk()->assertHeaderMissing('Set-Cookie');
    $this->get('/robots.txt')->assertOk()->assertHeaderMissing('Set-Cookie');
});

it('only disallows paths that exist as routes', function () {
    app()->detectEnvironment(fn () => 'production');

    preg_match_all('/^Disallow: (\S+)$/m', $this->get('/robots.txt')->getContent(), $m);
    $uris = collect(Route::getRoutes()->getRoutes())->map(fn ($r) => '/'.ltrim($r->uri(), '/'));

    foreach ($m[1] as $path) {
        expect($uris->contains(fn ($u) => str_starts_with($u, rtrim($path, '/'))))->toBeTrue("No route for $path");
    }
});
