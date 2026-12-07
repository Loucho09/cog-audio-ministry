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

it('labels the sidebar with the admin\'s own branch, or all branches for the super admin', function () {
    $alpha = Branch::factory()->create(['name' => 'Alpha Branch']);
    Branch::factory()->create(['name' => 'Bravo Branch']);

    $this->actingAs(User::factory()->branchAdmin($alpha)->create())->get('/admin/users')
        ->assertOk()
        ->assertSee('ADMIN · ALPHA BRANCH')
        ->assertDontSee('ADMIN · BRAVO BRANCH');

    $this->actingAs(User::factory()->superAdmin()->create())->get('/admin/users')
        ->assertOk()
        ->assertSee('ADMIN · ALL BRANCHES');
});

it('maps status colours like the admin home tags: blue good, orange needs action, grey neutral, red problem; never green or amber', function () {
    $this->actingAs(User::factory()->superAdmin()->create())->get('/admin/users')->assertOk();

    $colors = FilamentColor::getColors();

    expect($colors['success'])->toBe(Color::Sky)
        ->and($colors['info'])->toBe(Color::Sky)
        ->and($colors['warning'])->toBe(Color::Orange)
        ->and($colors['danger'])->toBe(Color::Red)
        ->and($colors['gray'])->toBe(Color::Slate)
        ->and($colors)->not->toContain(Color::Green)
        ->and($colors)->not->toContain(Color::Amber);
});

it('draws the one admin nav on every admin page: brand text, page kicker, homepage link, rail and bottom bar, no Filament top bar', function () {
    $branch = Branch::factory()->create(['name' => 'Alpha Branch']);

    $html = $this->actingAs(User::factory()->branchAdmin($branch)->create())->get('/admin/events')
        ->assertOk()
        ->assertSee('data-admin-brand', false)
        ->assertSee('data-page-kicker', false)
        ->assertSee('data-preview-site-link', false)
        ->assertSee('View homepage as visitor')
        ->assertSee('data-admin-rail', false)
        ->assertSee('data-admin-bottom', false)
        ->assertSee('All admin pages')
        ->getContent();

    expect($html)->not->toContain('fi-topbar-ctn')
        ->and(substr_count($html, 'ADMIN · ALPHA BRANCH'))->toBeGreaterThanOrEqual(2);
});

// Filament builds the menu once per app instance, so each role gets its own test (one request each).
function moreSheet(User $user): string
{
    return str(test()->actingAs($user)->get('/admin/events')->assertOk()->getContent())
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

it('stacks every admin table into cards on phones', function () {
    $this->actingAs(User::factory()->superAdmin()->create())->get('/admin/users')
        ->assertOk()
        ->assertSee('fi-ta-table-stacked-on-mobile', false);
});

it('keeps the V14 skin on tokens only: no hex colours, one set of skin radius and shadow tokens (S6a)', function () {
    $css = file_get_contents(resource_path('css/filament/admin-skin.css'));

    expect($css)->toContain("@import '../tokens.css';")
        ->and(preg_match('/#[0-9a-fA-F]{3,8}\b/', $css))->toBe(0)
        ->and(substr_count($css, '--cog-radius: var(--radius-card)'))->toBe(1)
        ->and(substr_count($css, '--cog-shadow: var(--shadow-card)'))->toBe(1)
        ->and(substr_count($css, '--cog-shadow-lift: var(--shadow-lift)'))->toBe(1)
        ->and($css)->not->toContain('gradient(');
});

it('uses the shared admin nav as the pill top bar and icon rail, never Filament\'s own sidebar or top bar (S6a)', function () {
    $panel = Filament\Facades\Filament::getPanel('admin');

    expect($panel->hasTopbar())->toBeFalse()
        ->and($panel->hasNavigation())->toBeFalse()
        ->and($panel->isSidebarCollapsibleOnDesktop())->toBeFalse();

    $html = $this->actingAs(User::factory()->branchAdmin(Branch::factory()->create())->create())->get('/admin/join-applications')
        ->assertOk()->getContent();

    expect($html)->toContain('data-admin-rail')
        ->and($html)->toContain('data-admin-pills')
        ->and($html)->not->toContain('fi-sidebar-nav');
});
