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

// The phone app hides [data-app-hide]: the site header and footer must each sit directly inside their own wrapper.
it('wraps both the site header and footer so the phone app hides them', function (string $route) {
    $html = $this->get(route($route))->assertOk()->getContent();

    expect($html)
        ->toMatch('/<div data-app-hide>\s*<div class="imm[^"]*">\s*<header class="imm-bar/')
        ->toMatch('/<div data-app-hide>\s*<div class="imm[^"]*">\s*<footer class="imm-footer/');
})->with(['join.create', 'join.thanks']);

it('gives the thank-you page the public focus and press styles, but not the join form', function () {
    expect($this->get(route('join.thanks'))->getContent())->toContain('class="imm imm-page imm-join"')
        ->and($this->get(route('join.create'))->getContent())->not->toContain('class="imm imm-page imm-join"');
});

it('paints the inline join card and its first step before JavaScript runs, so the footer does not jump', function () {
    $html = $this->get(route('join.create'))->getContent();

    expect($html)->toContain('<div x-ref="root"  class="join-sheet ')
        ->toContain('<div data-step="1" x-show="step === 1" >');

    // The homepage sheet stays hidden until Alpine opens it.
    expect($this->get(route('home'))->getContent())->toContain('<div x-ref="root"  x-show="open" x-cloak  class="join-sheet ');
});
