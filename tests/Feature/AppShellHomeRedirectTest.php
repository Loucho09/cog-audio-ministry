<?php

use App\Models\Branch;
use App\Models\User;

/*
 * Inside the Android app (TWA) or an installed PWA, guests never see the public homepage:
 * a small inline script on `/` sends them to the login page. Normal browsers are unchanged.
 */

beforeEach(function () {
    $this->branch = Branch::factory()->create(['is_main' => true]);
});

it('adds the app redirect script to the homepage for guests', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('data-app-shell-detect', false)
        ->assertSee('data-app-shell-redirect', false)
        ->assertSee("sessionStorage.setItem('cog-in-app', '1')", false)
        ->assertSee('location.replace(', false)
        ->assertSee(route('login'), false);
});

it('leaves the redirect out during the admin site preview', function () {
    $admin = User::factory()->branchAdmin($this->branch)->create();

    $this->actingAs($admin)->post(route('site-preview.start'));

    $this->get('/')
        ->assertOk()
        ->assertSee('data-preview-banner', false)
        ->assertSee('data-app-shell-detect', false)
        ->assertDontSee('data-app-shell-redirect', false)
        ->assertDontSee('location.replace(', false);
});

it('marks the app tab on the login page without redirecting', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertSee('data-app-shell-detect', false)
        ->assertSee("sessionStorage.setItem('cog-in-app', '1')", false)
        ->assertDontSee('data-app-shell-redirect', false)
        ->assertDontSee('location.replace(', false);
});

it('still sends a signed-in member from the homepage to the dashboard', function () {
    $member = User::factory()->member($this->branch)->create();

    $this->actingAs($member)
        ->get('/')
        ->assertRedirect(route('dashboard'));
});

it('marks the login Home button to be hidden inside the app', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertSee('.in-app [data-app-hide] { display: none !important; }', false)
        ->assertSee("document.documentElement.classList.add('in-app')", false)
        ->assertSee('data-app-hide', false);
});

it('counts the iPhone app (its user agent) as in the app', function () {
    $this->get('/')->assertOk()->assertSee("navigator.userAgent.indexOf('COGAudioApp-iOS/') !== -1", false);
    $this->get(route('login'))->assertOk()->assertSee("navigator.userAgent.indexOf('COGAudioApp-iOS/') !== -1", false);
});

it('counts only our own Android app referrer as in the app, not the Google app', function () {
    $html = $this->get('/')->assertOk()->getContent();

    expect($html)
        ->toContain("'android-app:\\/\\/online.cogaudioministry.app'")
        ->not->toContain("document.referrer.indexOf('android-app://') === 0");
});

it('offers Log in or See the website when a link opened the app, with an Always box', function () {
    $html = $this->get('/')->assertOk()->getContent();

    expect($html)
        ->toContain('data-app-choice')
        ->toContain("document.documentElement.classList.add('app-choose')")
        ->toContain("localStorage.getItem('cog-link-choice')")
        ->toContain('Where would you like to go?')
        ->toContain('See the website')
        ->toContain('Always do this on this phone')
        ->toContain('href="'.route('login').'" data-app-choice-pick="login"');
});

it('leaves the link choice out for signed-in admins previewing the site', function () {
    $admin = User::factory()->branchAdmin($this->branch)->create();
    $this->actingAs($admin)->post(route('site-preview.start'));

    $this->get('/')->assertOk()->assertDontSee('data-app-choice', false);
});

it('lets the app login page clear a remembered link choice', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertSee('data-app-choice-reset', false)
        ->assertSee("localStorage.removeItem('cog-link-choice')", false)
        ->assertSee('Ask me again when a link opens the app');
});
