<?php

use App\Models\Branch;
use App\Models\JoinApplication;
use App\Models\User;

// V14 list pages (S6c): every Filament resource list is restyled by the admin skin only (no published Filament views):
// soft rows, a primary bulk strip, LIVE-red destructive actions, a stronger navy scrim, round page pills, phone row menus
// that open above the next row. Branch scoping and access stay exactly as before.

beforeEach(function () {
    $this->css = file_get_contents(resource_path('css/filament/admin-skin.css'));
    $this->alpha = Branch::factory()->create(['name' => 'Alpha']);
    $this->bravo = Branch::factory()->create(['name' => 'Bravo']);
});

it('styles list pages through the skin with tokens only: rows, bulk strip, danger, pagination, scrim', function () {
    $tokens = file_get_contents(resource_path('css/tokens.css'));
    $s6c = str($this->css)->after('---- 17. List pages (V14 S6c)')->before('/* Print')->toString();

    expect($s6c)->toContain('.fi-ta-row.fi-striped')
        ->toContain('.fi-ta-row.fi-selected')
        ->toContain('.fi-ta-selection-indicator')
        ->toContain('.fi-btn.fi-color.fi-color-danger:not(.fi-outlined)')
        ->toContain('--bg: rgb(var(--color-live))')
        ->toContain('--dark-bg: rgb(var(--color-live-tint))')
        ->toContain('.fi-dropdown-list-item.fi-color-danger')
        ->toContain('.fi-modal-icon-bg.fi-color-danger')
        ->toContain('.fi-pagination .fi-pagination-item.fi-active .fi-pagination-item-btn')
        ->toContain('.fi-ta-table-stacked-sorting .fi-input-wrp')
        ->not->toContain('gradient(')
        ->and(preg_match('/#[0-9a-fA-F]{3,8}\b/', $this->css))->toBe(0)
        ->and($this->css)->toContain('--cog-scrim: var(--scrim);')
        ->and(substr_count($tokens, '--scrim:'))->toBe(2);
});

it('centres the phone row button without a transform, so its menu opens above the next row', function () {
    $phoneActions = str($this->css)
        ->after('.fi-ta-table-stacked-on-mobile > tbody > tr > td.fi-ta-cell:has(> .fi-ta-actions) {')
        ->before('}')->toString();

    expect($phoneActions)->toContain('position: absolute')
        ->toContain('align-items: center')
        ->not->toContain('transform');
});

it('renders the join applications list for a branch admin with tabs, stacked phone table and only their branch', function () {
    JoinApplication::factory()->pending()->create(['branch_id' => $this->alpha->id, 'full_name' => 'Ana Alpha']);
    JoinApplication::factory()->pending()->create(['branch_id' => $this->bravo->id, 'full_name' => 'Ben Bravo']);

    $this->actingAs(User::factory()->branchAdmin($this->alpha)->create())->get('/admin/join-applications')
        ->assertOk()
        ->assertSee('fi-tabs', false)
        ->assertSee('fi-ta-table-stacked-on-mobile', false)
        ->assertSee('Ana Alpha')
        ->assertDontSee('Ben Bravo');
});

it('renders every branch on the list for the super admin', function () {
    JoinApplication::factory()->pending()->create(['branch_id' => $this->alpha->id, 'full_name' => 'Ana Alpha']);
    JoinApplication::factory()->pending()->create(['branch_id' => $this->bravo->id, 'full_name' => 'Ben Bravo']);

    $this->actingAs(User::factory()->superAdmin()->create())->get('/admin/join-applications')
        ->assertOk()
        ->assertSee('Ana Alpha')
        ->assertSee('Ben Bravo');
});

it('keeps list pages closed to members and visitors', function (string $path) {
    $this->actingAs(User::factory()->member($this->alpha)->create())->get($path)->assertRedirect(route('dashboard'));

    auth()->logout();
    $this->get($path)->assertRedirect('/admin/login');
})->with(['/admin/join-applications', '/admin/users', '/admin/equipment']);
