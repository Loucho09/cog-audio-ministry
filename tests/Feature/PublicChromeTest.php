<?php

use App\Models\Branch;
use App\Models\User;
use App\Support\HomeRedirect;
use App\Support\SitePreview;
use Illuminate\Support\Str;

// The one header and footer of the public site (components/immersive/bar and footer) on the inner pages.

dataset('inner pages', ['/serve', '/churches', '/join', '/privacy', '/terms']);

beforeEach(fn () => $this->withoutVite());

it('renders the immersive header and footer', function (string $path) {
    $this->get($path)->assertOk()
        ->assertSee('class="imm-bar imm-solid-bar"', false)
        ->assertSee('<footer class="imm-footer">', false)
        ->assertSee('data-imm-dust', false)
        ->assertDontSee('data-immersive', false)
        ->assertDontSee('<nav aria-label="Main"', false);
})->with('inner pages');

it('links sections back to the homepage', function (string $path) {
    $this->get($path)->assertOk()
        ->assertSee('href="'.route('home').'#about"', false)
        ->assertSee('href="'.route('home').'#contact"', false)
        ->assertDontSee('href="#about"', false)
        ->assertDontSee('href="#contact"', false);
})->with('inner pages');

// Phones have no header menu, so the footer carries the section links the old footer had.
it('keeps the section and contact links in the footer', function (string $path) {
    config(['ministry.messenger_url' => 'https://example.com/messenger', 'ministry.address' => 'Test Street']);

    $footer = Str::between($this->get($path)->assertOk()->getContent(), '<footer class="imm-footer">', '</footer>');

    foreach (['about', 'what-we-do', 'services', 'gallery'] as $id) {
        expect($footer)->toContain('href="'.route('home').'#'.$id.'"');
    }

    expect($footer)
        ->toContain('href="'.config('ministry.facebook_url').'"')
        ->toContain('href="https://example.com/messenger"')
        ->toContain('href="mailto:'.config('ministry.email').'"')
        ->toContain('Test Street');
})->with('inner pages');

it('marks Join as the current page on the join page only', function () {
    $this->get('/join')->assertSee('aria-current="page"', false);
    $this->get('/serve')->assertDontSee('aria-current="page"', false);
});

it('shows Dashboard to a signed-in member', function () {
    $user = User::factory()->member(Branch::factory()->create())->create();

    $html = $this->actingAs($user)->get('/serve')->assertOk()->getContent();
    $header = Str::between($html, '<header class="imm-bar', '</header>');

    expect($header)
        ->toContain('href="'.HomeRedirect::url($user).'"')
        ->toContain('>Dashboard</a>')
        ->not->toContain('href="'.route('login').'"');
    expect($html)->not->toContain('Member Login');
});

it('puts the preview banner above the header', function () {
    $admin = User::factory()->branchAdmin(Branch::factory()->create())->create();

    $this->actingAs($admin)
        ->withSession([SitePreview::SESSION_KEY => now()->addMinutes(10)->getTimestamp()])
        ->get('/serve')->assertOk()
        ->assertSeeInOrder(['data-preview-banner', 'imm-preview', 'class="imm-bar', 'href="'.route('login').'"'], false);
});

// Entrances start hidden only from JavaScript (resources/js/immersive/entrances.js), so no-JS visitors see everything.
it('never hides public content in server HTML', function (string $path) {
    $branch = Branch::factory()->create(['slug' => 'test-church']);

    $html = $this->get($path)->assertOk()->getContent();

    expect($html)
        ->not->toMatch('/style="[^"]*opacity:\s*0(?![.\d])/')
        ->not->toMatch('/class="[^"]*\b(imm-await|reveal-ready)\b/')
        ->not->toContain('data-reveal');
})->with(['/', '/serve', '/churches', '/churches/test-church', '/join', '/join/thanks', '/privacy', '/terms', '/login', '/forgot-password']);

it('marks the inner page sections that enter once', function () {
    Branch::factory()->create(['slug' => 'test-church']);

    foreach (['/serve', '/churches', '/churches/test-church'] as $path) {
        // Its own attribute: [data-enter] belongs to the app's page entrance (app-motion.css).
        $html = $this->get($path)->assertSee('data-imm-enter', false)->getContent();
        expect($html)->not->toMatch('/\sdata-enter[\s=>]/');
    }
});
