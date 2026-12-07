<?php

use App\Models\Branch;
use App\Models\User;

it('renders one accessible theme toggle button in the navbar', function () {
    $dom = new DOMDocument;
    @$dom->loadHTML($this->get('/')->assertOk()->getContent());
    $xpath = new DOMXPath($dom);

    $toggle = $xpath->query('//header//button[@data-theme-toggle]');

    expect($toggle->length)->toBe(1)
        ->and($toggle->item(0)->getAttribute('type'))->toBe('button')
        ->and($toggle->item(0)->getAttribute('aria-label'))->toBe('Dark mode')
        ->and($toggle->item(0)->getAttribute('aria-pressed'))->toBe('false')
        ->and($toggle->item(0)->getAttribute(':aria-pressed'))->toBe('dark.toString()')
        ->and($toggle->item(0)->getAttribute('class'))->not->toContain('lg:hidden');
});

it('applies the saved or device theme in the head before styles load', function () {
    $html = $this->get('/')->assertOk()->getContent();

    $head = substr($html, 0, strpos($html, '</head>'));
    $script = strpos($head, "localStorage.getItem('theme')");

    expect($script)->not->toBeFalse()
        ->and($head)->toContain('prefers-color-scheme: dark')
        ->and($script)->toBeLessThan(strpos($head, '<link rel="stylesheet"') ?: PHP_INT_MAX);
});

it('uses class-based dark mode with CSS-variable theme tokens', function () {
    $config = file_get_contents(base_path('tailwind.config.js'));
    $css = file_get_contents(resource_path('css/app.css'));

    expect($config)->toContain("darkMode: 'class'")
        ->and($config)->toContain('var(--color-background)')
        ->and($css)->toContain(':root')
        ->and($css)->toContain('.dark');
});

/*
 * Dark-mode circle wipe (V14 S3): every theme toggle (public navbar, member app shell, admin nav on /roster and Filament)
 * uses the one shared wipe (window.cogThemeWipe from x-site.theme-script) and keeps its label and aria-pressed.
 */
function themeToggles(string $html): DOMNodeList
{
    $dom = new DOMDocument;
    @$dom->loadHTML($html);

    return (new DOMXPath($dom))->query('//button[@data-theme-toggle]');
}

dataset('theme wipe pages', [
    'public site, visitor' => [null, '/'],
    'member app shell' => ['member', '/dashboard'],
    'admin nav on the week board' => ['branch-admin', '/roster'],
    'admin nav on a Filament page' => ['branch-admin', '/admin'],
    'admin nav for the super-admin' => ['super-admin', '/admin/announcements'],
]);

it('wires every theme toggle to the shared circle wipe and keeps its aria', function (?string $role, string $url) {
    $branch = Branch::factory()->create();
    $user = match ($role) {
        'member' => User::factory()->member($branch)->create(),
        'branch-admin' => User::factory()->branchAdmin($branch)->create(),
        'super-admin' => User::factory()->superAdmin()->create(),
        default => null,
    };

    $html = ($user ? $this->actingAs($user) : $this)->get($url)->assertOk()->getContent();
    $head = substr($html, 0, strpos($html, '</head>'));
    $toggles = themeToggles($html);

    expect($head)->toContain('window.cogThemeWipe = function')
        ->toContain('startViewTransition')
        ->toContain('prefers-reduced-motion: reduce')
        ->and($toggles->length)->toBeGreaterThan(0);

    foreach ($toggles as $toggle) {
        expect($toggle->hasAttribute('data-theme-wipe'))->toBeTrue()
            ->and($toggle->getAttribute('x-data'))->toContain('window.cogThemeWipe(this.$el, run)')
            ->and($toggle->getAttribute('aria-label'))->toBe('Dark mode')
            ->and($toggle->getAttribute(':aria-pressed'))->toBe('dark.toString()');
    }
})->with('theme wipe pages');

it('keeps the wipe CSS in one shared file used by the site and the admin skin', function () {
    $wipe = file_get_contents(resource_path('css/theme-wipe.css'));

    expect($wipe)->toContain('var(--motion-wipe) var(--ease-out-soft)')
        ->toContain('circle(0 at var(--wipe-x) var(--wipe-y))')
        ->toContain('mix-blend-mode: normal')
        ->not->toMatch('/#[0-9a-fA-F]{3,8}\b/')
        ->and(file_get_contents(resource_path('css/app.css')))->toContain("@import './theme-wipe.css';")
        ->and(file_get_contents(resource_path('css/filament/admin-skin.css')))->toContain("@import '../theme-wipe.css';");
});
