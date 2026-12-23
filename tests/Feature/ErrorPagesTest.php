<?php

use App\Models\Branch;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Vite;

test('an unknown url renders the branded 404 page, not the default one', function () {
    config(['app.debug' => false]);

    $this->get('/this-page-does-not-exist-anywhere')
        ->assertNotFound()
        ->assertSee("We can't find that page.")
        ->assertSee('COG Audio Ministry')
        ->assertSee('Go to the homepage')
        ->assertSee('<meta name="robots" content="noindex">', false)
        ->assertDontSee('Whoops')
        ->assertDontSee('Stack trace');
});

test('a 404 page still renders branded with debug on', function () {
    config(['app.debug' => true]);

    $this->get('/this-page-does-not-exist-anywhere')
        ->assertNotFound()
        ->assertSee("We can't find that page.")
        ->assertDontSee('Whoops');
});

test('a member hitting an admin-only page gets the branded 403 without the policy message', function () {
    config(['app.debug' => false]);
    $branch = Branch::factory()->create();
    $member = User::factory()->member($branch)->create();

    $this->actingAs($member)
        ->get(route('roster.board'))
        ->assertForbidden()
        ->assertSee("You don't have access to this page.")
        ->assertSee('noindex', false)
        ->assertDontSee('This action is unauthorized');
});

test('the 403, 404, 419, 429, 500 and 503 views render without touching the database', function () {
    config(['app.debug' => false]);
    DB::enableQueryLog();

    $cases = [
        'errors.403' => "You don't have access to this page.",
        'errors.404' => "We can't find that page.",
        'errors.419' => 'This page expired. Please refresh and try again.',
        'errors.429' => 'Too many tries. Please wait a minute and try again.',
        'errors.500' => 'Something went wrong on our side. Please try again in a moment.',
        'errors.503' => "We're doing quick maintenance. Please check back soon.",
    ];

    foreach ($cases as $view => $copy) {
        $this->view($view, ['exception' => new RuntimeException('secret database credentials')])
            ->assertSee($copy)
            ->assertSee('Go to the homepage')
            ->assertSee('<meta name="robots" content="noindex">', false)
            ->assertDontSee('secret database credentials');
    }

    expect(DB::getQueryLog())->toBeEmpty();
    DB::disableQueryLog();
});

test('the 500 page never prints the exception message', function () {
    config(['app.debug' => false]);

    $this->view('errors.500', ['exception' => new RuntimeException('internal detail xyz')])
        ->assertDontSee('internal detail xyz');
});

test('the 500 page still renders when the Vite build is missing (bad deploy)', function () {
    Vite::useManifestFilename('missing-manifest.json');

    $this->view('errors.500')
        ->assertSee('Something went wrong on our side')
        ->assertDontSee('/build/assets/', false);
});

test('error pages offer home and back', function () {
    config(['app.debug' => false]);

    $this->get('/this-page-does-not-exist-anywhere')
        ->assertSee('href="'.route('home').'"', false)
        ->assertSee('data-err-back', false)
        ->assertSee('Go back');
});

test('error pages carry their own styles, in the same Platinum and navy as the site', function () {
    $html = (string) $this->view('errors.404');
    $immersive = file_get_contents(resource_path('css/immersive.css'));

    expect($html)->not->toContain('/build/assets/');

    preg_match_all('/--im-(?:bg|ink|body|accent|accent-text): (#[0-9a-f]{6});/', $html, $matches);

    expect($matches[0])->toHaveCount(10);

    foreach ($matches[0] as $declaration) {
        expect($immersive)->toContain($declaration);
    }
});

it('preloads only the font weights the error page declares', function () {
    $html = $this->get('/no-such-page')->assertNotFound()->getContent();

    preg_match_all('#rel="preload" href="[^"]*/([a-z0-9-]+\.woff2)"#', $html, $preloads);
    expect($preloads[1])->not->toBeEmpty();
    foreach ($preloads[1] as $file) {
        expect($html)->toMatch('#src: url\(\'[^\']*'.preg_quote($file, '#').'\'\)#');
    }
});
