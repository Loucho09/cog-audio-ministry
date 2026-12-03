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

it('uses brand-only status colours: success is the Done blue, warning the Waiting grey, never green or amber', function () {
    $this->actingAs(User::factory()->superAdmin()->create())->get('/admin/users')->assertOk();

    $colors = FilamentColor::getColors();

    expect($colors['success'])->toBe(Color::Sky)
        ->and($colors['warning'])->toBe(Color::Slate)
        ->and($colors['success'])->not->toBe(Color::Green)
        ->and($colors['warning'])->not->toBe(Color::Amber);
});
