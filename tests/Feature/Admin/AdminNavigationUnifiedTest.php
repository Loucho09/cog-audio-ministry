<?php

use App\Http\Middleware\RedirectNonAdminsFromPanel;
use App\Models\Branch;
use App\Models\JoinApplication;
use App\Models\User;
use App\Support\AdminNavigation;

/*
 * One admin navigation (admin nav fix, 2026-12-07): /admin (Overview), /roster and every Filament resource page render the same
 * menu (x-admin-nav + App\Support\AdminNavigation): same items, same labels, same order, same badges. Members never get it.
 */

/** @return list<string> "key|label|badge" for every nav item in the page, in page order (pills, rail, tabs, More sheet). */
function navItems(string $html): array
{
    expect($html)->toContain('data-admin-nav');

    return collect(explode('data-nav-item="', $html))->skip(1)->map(function (string $chunk): string {
        $key = strstr($chunk, '"', true);
        preg_match('#data-nav-label[^>]*>([^<]*)<#', $chunk, $label);
        preg_match('#data-nav-badge[^>]*>([^<]*)<#', $chunk, $badge);

        return $key.'|'.trim($label[1] ?? '').'|'.($badge[1] ?? '');
    })->values()->all();
}

beforeEach(function () {
    $this->branch = Branch::factory()->create(['name' => 'Nav Branch']);
    // Something to count, so the badges are part of the comparison.
    JoinApplication::factory()->pending()->count(2)->create(['branch_id' => $this->branch->id]);
});

$pages = ['/admin', '/roster', '/admin/announcements'];

it('renders the same admin nav on Overview, the week board and a Filament page for a branch-admin', function () use ($pages) {
    $admin = User::factory()->branchAdmin($this->branch)->create();

    $menus = collect($pages)->map(fn (string $url): array => navItems($this->actingAs($admin)->get($url)->assertOk()->getContent()));

    expect($menus[0])->not->toBeEmpty()
        ->and($menus[1])->toBe($menus[0])
        ->and($menus[2])->toBe($menus[0])
        ->and($menus[0])->toContain('overview|Overview|2')
        ->toContain('week-board|Week board|')
        ->toContain('join-application|Join applications|2')
        ->toContain('announcement|Announcements|')
        ->not->toContain('branch|Branches|');
});

it('renders the same admin nav on every page for the super-admin, including Branches', function () use ($pages) {
    $super = User::factory()->superAdmin()->create();

    $menus = collect([...$pages, '/admin/users'])->map(fn (string $url): array => navItems($this->actingAs($super)->get($url)->assertOk()->getContent()));

    expect($menus->unique(fn (array $menu): string => implode(',', $menu)))->toHaveCount(1)
        ->and($menus[0])->toContain('branch|Branches|')
        ->toContain('user|Members|');
});

it('uses one label per item at every size (never "News" or "Board")', function () {
    $html = $this->actingAs(User::factory()->branchAdmin($this->branch)->create())->get('/admin/announcements')->getContent();
    $labels = collect(navItems($html))->map(fn (string $item): string => explode('|', $item)[1]);

    expect($labels)->not->toContain('News')->not->toContain('Board')
        ->and($labels->filter(fn (string $label): bool => $label === 'Announcements')->count())->toBeGreaterThanOrEqual(2);
});

it('marks the current page active in the one nav', function () {
    $admin = User::factory()->branchAdmin($this->branch)->create();

    expect($this->actingAs($admin)->get('/admin/announcements')->getContent())
        ->toMatch('#data-nav-item="announcement"\s+aria-current="page"#');
    expect($this->actingAs($admin)->get('/roster')->getContent())
        ->toMatch('#data-nav-item="week-board"\s+aria-current="page"#');
});

it('keeps the badge source in one place: the menu and the resource agree', function () {
    $admin = User::factory()->branchAdmin($this->branch)->create();
    $this->actingAs($admin)->get('/admin')->assertOk();

    $menu = app(AdminNavigation::class)->for($admin);
    $applications = collect($menu['main'])->firstWhere('key', 'join-application');

    expect($applications['badge'])->toBe('2');
});

it('never gives a member the admin nav, and keeps the redirect / 403', function () {
    $member = User::factory()->member($this->branch)->create();

    $this->actingAs($member)->get('/admin')->assertRedirect(route('dashboard'))
        ->assertSessionHas('status', RedirectNonAdminsFromPanel::MESSAGE);
    $this->actingAs($member)->get('/admin/announcements')->assertRedirect(route('dashboard'));
    $this->actingAs($member)->get('/roster')->assertForbidden();
    $this->actingAs($member)->get('/dashboard')->assertOk()->assertDontSee('data-admin-nav', false);
});

it('sends guests to the login page without any nav', function () {
    $this->get('/admin/announcements')->assertRedirect('/login');
    $this->get('/login')->assertOk()->assertDontSee('data-admin-nav', false);
});

it('has no separate admin login page (removed 2026-12-09; admins sign in at /login)', function () {
    $this->get('/admin/login')->assertNotFound();
});
