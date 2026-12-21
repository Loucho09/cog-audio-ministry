<?php

use App\Models\Branch;
use App\Models\User;
use Filament\Support\Colors\Color;
use Filament\Support\Facades\FilamentColor;

/*
 * The /admin brand skin (brain/Features/admin-panel-restyle.md): brand fonts, the skin stylesheet hook and theme sync
 * are on every panel page, and the public site still renders after the tokens moved to tokens.css.
 */

it('loads the brand fonts, skin and theme sync on admin pages', function () {
    $admin = User::factory()->branchAdmin(Branch::factory()->create())->create();

    $this->actingAs($admin)->get('/admin/users')
        ->assertOk()
        ->assertSee("--font-family: 'Schibsted Grotesk'", false)
        ->assertSee("--font-family-mono: 'JetBrains Mono'", false)
        ->assertSee('filament:theme:mode', false)
        ->assertSee('admin-skin', false);
});

it('still renders the public homepage for visitors', function () {
    $this->get('/')->assertOk();
});

it('labels the page header with the admin\'s own branch, or all branches for the super admin', function () {
    $alpha = Branch::factory()->create(['name' => 'Alpha Branch']);
    Branch::factory()->create(['name' => 'Bravo Branch']);

    $this->actingAs(User::factory()->branchAdmin($alpha)->create())->get('/admin/users')
        ->assertOk()
        ->assertSee('data-page-kicker>ALPHA BRANCH<', false)
        ->assertDontSee('BRAVO BRANCH');

    $this->actingAs(User::factory()->superAdmin()->create())->get('/admin/users')
        ->assertOk()
        ->assertSee('data-page-kicker>ALL BRANCHES<', false);
});

it('maps status colours: blue good, dark ink needs action, grey neutral, red problem; never green, amber or orange', function () {
    $this->actingAs(User::factory()->superAdmin()->create())->get('/admin/users')->assertOk();

    $colors = FilamentColor::getColors();

    expect($colors['success'])->toBe(Color::Sky)
        ->and($colors['info'])->toBe(Color::Sky)
        ->and($colors['warning'])->toBe(Color::Slate)
        ->and($colors['danger'])->toBe(Color::Red)
        ->and($colors['gray'])->toBe(Color::Slate)
        ->and($colors)->not->toContain(Color::Green)
        ->and($colors)->not->toContain(Color::Amber)
        ->and($colors)->not->toContain(Color::Orange);
});

it('draws the one admin nav on every admin page: brand text, page kicker, homepage link, bottom bar, no rail, no Filament top bar', function () {
    $branch = Branch::factory()->create(['name' => 'Alpha Branch']);

    $html = $this->actingAs(User::factory()->branchAdmin($branch)->create())->get('/admin/announcements')
        ->assertOk()
        ->assertSee('data-admin-brand', false)
        ->assertSee('data-page-kicker', false)
        ->assertSee('data-preview-site-link', false)
        ->assertSee('View homepage as visitor')
        ->assertDontSee('data-admin-rail', false)
        ->assertSee('data-admin-bottom', false)
        ->assertSee('All admin pages')
        ->getContent();

    expect($html)->not->toContain('fi-topbar-ctn')
        ->and($html)->toContain('Admin · Alpha Branch')->toContain('data-page-kicker>ALPHA BRANCH<')->not->toContain('ADMIN · ');
});

// Filament builds the menu once per app instance, so each role gets its own test (one request each).
function moreSheet(User $user): string
{
    return str(test()->actingAs($user)->get('/admin/announcements')->assertOk()->getContent())
        ->after('id="admin-more"')->toString();
}

it('lists the full admin menu in the More sheet for a branch admin (no Branches)', function () {
    expect(moreSheet(User::factory()->branchAdmin(Branch::factory()->create())->create()))
        ->toContain('Covers &amp; swaps')->toContain('Skills')
        ->not->toContain('<span data-nav-label>Branches</span>');
});

it('lists Branches in the More sheet for the super admin', function () {
    expect(moreSheet(User::factory()->superAdmin()->create()))->toContain('<span data-nav-label>Branches</span>');
});

it('keeps no left gutter for the removed icon rail, and clears the bottom bar up to 1023px', function () {
    $skin = file_get_contents(resource_path('css/filament/admin-skin.css'));
    $labels = file_get_contents(resource_path('views/equipment/labels.blade.php'));
    $shell = file_get_contents(resource_path('views/components/admin-shell.blade.php'));

    expect($skin)->not->toContain('padding-inline-start: 4rem')
        ->and($labels)->not->toContain('padding-left: 4rem')->toContain('(max-width: 1023.98px) { .cog-labels-screen { padding-bottom')
        ->and($shell)->not->toContain('sm:pl-')->toContain('lg:pb-12')->not->toContain('sm:pb-')
        ->and(file_get_contents(resource_path('css/roster.css')))->toMatch('/@media \(max-width: 1023\.98px\) \{\s*\.roster-ui\.rx-selbar/');
});

it('stacks every admin table into cards on phones', function () {
    $this->actingAs(User::factory()->superAdmin()->create())->get('/admin/users')
        ->assertOk()
        ->assertSee('fi-ta-table-stacked-on-mobile', false);
});

it('keeps the skin on tokens only: no hex colours, no gradients, one set of skin radius and shadow tokens', function () {
    $css = file_get_contents(resource_path('css/filament/admin-skin.css'));

    expect($css)->toContain("@import '../tokens.css';")
        ->and(preg_match('/#[0-9a-fA-F]{3,8}/', $css))->toBe(0)
        ->and(substr_count($css, '--cog-radius: 1.125rem'))->toBe(1)
        ->and(substr_count($css, '--cog-radius: 1.75rem'))->toBe(1)
        ->and(substr_count($css, '--cog-shadow-lift: var(--shadow-lift)'))->toBe(1)
        ->and($css)->not->toContain('gradient(');
});

it('sets the Platinum colors on the admin panel only, so the shared tokens stay as they are', function () {
    $css = file_get_contents(resource_path('css/filament/admin-skin.css'));
    $palette = str_replace("\r\n", "\n", file_get_contents(resource_path('css/admin-platinum.css')));
    $root = str($css)->after(':root {')->before('}')->toString();
    // One palette for the panel (.fi-body) and the admin /dashboard (body.cog-platinum), nowhere else.
    $light = str($palette)->after("\n.fi-body,\n.cog-platinum {")->before('}')->toString();
    $dark = str($palette)->after("\n.dark .fi-body,\n.dark .cog-platinum {")->before('}')->toString();

    expect($root)->not->toContain('--color-')
        ->and(substr_count($palette, '{'))->toBe(2)
        ->and($css)->toContain("@import '../admin-platinum.css';")->not->toContain('--color-background:')
        ->and(file_get_contents(resource_path('css/account.css')))->toContain("@import './admin-platinum.css';")
        ->and($light)->toContain('--color-background: 228 232 237;')
        ->toContain('--color-muted: 86 96 112;')
        ->toContain('--color-warn: 15 23 42;')
        ->and($dark)->toContain('--color-background: 11 17 32;')
        ->toContain('--color-surface: 20 31 55;')
        ->and(file_get_contents(resource_path('css/tokens.css')))->toContain('--color-background: 238 242 247;')
        ->not->toContain('228 232 237');

    // The shared menu carries the same values itself, so it looks the same on /roster (which keeps its own page colors).
    $menu = file_get_contents(resource_path('css/admin-menu.css'));
    foreach (['.an-nav {' => $light, '.dark .an-nav {' => $dark] as $selector => $panel) {
        preg_match_all('/--color-(?:background|section|surface|border|control|body|muted): [\d ]+;/', str($menu)->after("\n".$selector)->before('}')->toString(), $values);
        expect($values[0])->not->toBeEmpty();
        foreach ($values[0] as $value) {
            expect($panel)->toContain($value);
        }
    }
    expect(preg_match('/#[0-9a-fA-F]{3,8}\b/', $menu))->toBe(0)
        ->and($menu)->not->toContain('gradient(');

    // The Week board and the member pages never load the admin skin.
    foreach (['components/admin-layout', 'roster/board', 'layouts/app'] as $view) {
        expect(file_get_contents(resource_path("views/{$view}.blade.php")))->not->toContain('admin-skin.css');
    }
});

it('draws page cards without a fill, but keeps dialogs, menus and toasts solid', function () {
    $css = file_get_contents(resource_path('css/filament/admin-skin.css'));
    $cards = str($css)->after('/* Cards on the page:')->before('}')->toString();
    $layers = str($css)->after('/* Layers that sit over the page')->before('}')->toString();

    // The list card is the rows only (the search and filter pills sit above it), so its frame is in admin-lists.css.
    $list = str(file_get_contents(resource_path('css/filament/admin-lists.css')))->after(".fi-ta-ctn .fi-ta-main .fi-ta-content-ctn,\n")->before('}')->toString();

    expect($list)->toContain('border: 1px solid var(--cog-line)')->toContain('border-radius: var(--cog-radius)')->not->toContain('background')
        ->and($cards)->toContain('.fi-section')
        ->toContain('background-color: transparent')
        ->not->toContain('.fi-modal-window')
        ->not->toContain('.fi-dropdown-panel')
        ->not->toContain('.fi-no-notification')
        ->and($layers)->toContain('.fi-modal-window,')
        ->toContain('.fi-dropdown-panel')
        ->toContain('.fi-no-notification')
        ->toContain('background-color: rgb(var(--color-surface))');
});

it('tells needs action and neutral status words apart by weight and edge, not only by color', function () {
    $badges = str(file_get_contents(resource_path('css/filament/admin-skin.css')))
        ->after('---- 9. Status words')->before('---- 10.');
    $needsAction = $badges->after('.fi-badge.fi-color-warning {')->before('}')->toString();
    $neutral = $badges->after('.fi-badge.fi-color-gray {')->before('}')->toString();

    expect($needsAction)->toContain('font-weight: 700')->toContain('--cog-badge-line: 2px')
        ->and($neutral)->toContain('font-weight: 500')->not->toContain('--cog-badge-line');
});

it('uses the shared admin nav as the pill top bar, never Filament\'s own sidebar or top bar (S6a)', function () {
    $panel = Filament\Facades\Filament::getPanel('admin');

    expect($panel->hasTopbar())->toBeFalse()
        ->and($panel->hasNavigation())->toBeFalse()
        ->and($panel->isSidebarCollapsibleOnDesktop())->toBeFalse();

    $html = $this->actingAs(User::factory()->branchAdmin(Branch::factory()->create())->create())->get('/admin/join-applications')
        ->assertOk()->getContent();

    expect($html)->toContain('data-admin-pills')
        ->and($html)->not->toContain('fi-sidebar-nav');
});
