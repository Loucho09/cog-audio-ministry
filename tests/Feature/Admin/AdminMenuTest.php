<?php

use App\Models\Branch;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Navigation\NavigationGroup;

/*
 * The Filament admin menu (owner-approved 2026-12-04): six top items, then Roster, Gear & Training, Setup (collapsed) and Help (Guides & Tutorials, added 2026-12-16).
 * Every item appears once. Branches is for the super-admin only.
 */

/** @return array<string, list<string>> group label ('' = no group) => item labels, in the order the sidebar shows them */
function adminMenu(User $user): array
{
    test()->actingAs($user)->get('/admin/users')->assertOk();

    return collect(Filament::getNavigation())
        ->mapWithKeys(fn (NavigationGroup $group): array => [
            (string) $group->getLabel() => collect($group->getItems())->map(fn ($item): string => (string) $item->getLabel())->values()->all(),
        ])
        ->all();
}

$top = ['Overview', 'Week board', 'Join applications', 'Members', 'Facebook links', 'Announcements', 'Reports'];
// Events live on the week board now (no menu item).
$roster = ['Duty roles', 'Covers & swaps', 'Thank-you notes'];
$gear = ['Gear', 'Training', 'Skills', 'Supplies'];

it('shows the super-admin the full menu in order, with Setup collapsed and Help (the guides) last', function () use ($top, $roster, $gear) {
    $menu = adminMenu(User::factory()->superAdmin()->create());

    expect(array_keys($menu))->toBe(['', 'Roster', 'Gear & Training', 'Setup', 'Help'])
        ->and($menu[''])->toBe($top)
        ->and($menu['Roster'])->toBe($roster)
        ->and($menu['Gear & Training'])->toBe([...$gear, 'Training lessons', 'Training progress', 'Practice songs']) // lesson editor: super-admin only
        ->and($menu['Setup'])->toBe(['Branches', 'Services', 'Gallery', 'Team', 'Member stories', 'Problem reports', 'App versions'])
        ->and($menu['Help'])->toBe(['Guides & Tutorials']);

    $labels = array_merge(...array_values($menu));
    expect($labels)->toBe(array_unique($labels));

    $groups = collect(Filament::getNavigation())->keyBy(fn (NavigationGroup $group): string => (string) $group->getLabel());
    expect($groups['Setup']->isCollapsed())->toBeTrue()
        ->and($groups['Roster']->isCollapsed())->toBeFalse()
        ->and($groups['Gear & Training']->isCollapsed())->toBeFalse()
        ->and($groups['Help']->isCollapsed())->toBeFalse();
});

it('shows a branch-admin the same menu without Branches', function () use ($top, $roster, $gear) {
    $menu = adminMenu(User::factory()->branchAdmin(Branch::factory()->create())->create());

    expect($menu[''])->toBe($top)
        ->and($menu['Roster'])->toBe($roster)
        ->and($menu['Gear & Training'])->toBe([...$gear, 'Training progress', 'Practice songs'])
        ->and($menu['Setup'])->toBe(['Services', 'Gallery', 'Team'])
        ->and($menu['Help'])->toBe(['Guides & Tutorials']);
});

it('renders the sidebar labels in menu order', function () {
    $this->actingAs(User::factory()->superAdmin()->create())
        ->get('/admin/users')
        ->assertOk()
        ->assertSeeInOrder([
            'Overview', 'Week board', 'Join applications', 'Members', 'Announcements', 'Reports',
            'Roster', 'Duty roles', 'Covers &amp; swaps', 'Thank-you notes',
            'Gear &amp; Training', 'Gear', 'Training', 'Skills', 'Supplies',
            'Setup', 'Branches', 'Services', 'Gallery', 'Team',
            'Help', 'Guides &amp; Tutorials',
        ], false);
});

it('keeps guests and members out of the admin menu', function () {
    $this->get('/admin/users')->assertRedirect();

    $this->actingAs(User::factory()->member(Branch::factory()->create())->create())
        ->get('/admin/users')
        ->assertDontSee('Covers &amp; swaps', false);
});
