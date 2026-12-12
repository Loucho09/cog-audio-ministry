<?php

it('shows a card for every way to serve with apply and share', function () {
    $roles = require resource_path('views/components/join/role-meta.php');

    $response = $this->get(route('serve'))->assertOk()->assertSee('No experience needed');

    foreach ($roles as $key => $role) {
        $response->assertSee($role['title'])
            ->assertSee('data-serve-role="'.$key.'"', false)
            ->assertSee(e(route('join.create', ['role' => $key])), false);
    }
    $response->assertSee('Share');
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
