<?php

it('marks the join page so the phone app hides the site menu and footer', function () {
    $html = $this->get(route('join.create'))->assertOk()->getContent();

    expect($html)
        ->toContain('data-app-shell-detect')
        ->toContain('data-app-bar')
        ->toContain('Back to sign in')
        ->toContain('<div data-app-hide>')
        ->not->toContain('data-app-shell-redirect');
});

it('keeps the website menu and footer in the page for normal browsers', function () {
    $this->get(route('join.create'))
        ->assertOk()
        ->assertSee('Member Login')
        ->assertSee('<footer class="imm-footer">', false);
});

it('gives the thank-you page the same phone app look', function () {
    $this->get(route('join.thanks'))
        ->assertOk()
        ->assertSee('data-app-bar', false)
        ->assertSee(route('login'), false);
});

it('leaves other public pages unchanged', function () {
    $this->get(route('home'))->assertOk()->assertDontSee('data-app-bar', false);
});
