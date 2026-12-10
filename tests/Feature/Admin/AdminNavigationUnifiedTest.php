<?php

use App\Filament\Resources\Announcements\AnnouncementResource;
use App\Filament\Resources\Branches\BranchResource;
use App\Filament\Resources\Events\EventResource;
use App\Http\Middleware\RedirectNonAdminsFromPanel;
use App\Models\Branch;
use App\Models\JoinApplication;
use App\Models\User;
use App\Support\AdminNavigation;
use Illuminate\Support\Str;

/*
 * One admin navigation (admin nav fix, 2026-12-07): /admin (Overview), /roster and every Filament resource page render the same
 * menu (x-admin-nav + App\Support\AdminNavigation): same items, same labels, same order, same badges. Members never get it.
 */

/** @return list<string> "key|label|badge" for every nav item in the page, in page order (pill bar, bottom bar, More), then the Add list. */
function navItems(string $html): array
{
    expect($html)->toContain('data-admin-nav');

    return collect(explode('data-nav-item="', $html))->skip(1)->map(function (string $chunk): string {
        $key = strstr($chunk, '"', true);
        preg_match('#data-nav-label[^>]*>([^<]*)<#', $chunk, $label);
        preg_match('#data-nav-badge[^>]*>([^<]*)<#', $chunk, $badge);

        return $key.'|'.trim($label[1] ?? '').'|'.($badge[1] ?? '');
    })->merge(addItems($html))->values()->all();
}

/** @return list<string> "add:key|label" for every box in the Add pop-up. */
function addItems(string $html): array
{
    preg_match_all('#data-add-item="([^"]+)".*?data-add-label>([^<]*)<#s', $html, $items, PREG_SET_ORDER);

    return array_map(fn (array $item): string => 'add:'.$item[1].'|'.$item[2], $items);
}

/** The More pop-up only. */
function morePages(string $html): string
{
    return Str::between($html, 'id="admin-more"', 'id="admin-add"');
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

it('lists every page except the two tabs in More, so nothing is unreachable at any size', function (string $role) {
    $user = $role === 'super-admin' ? User::factory()->superAdmin()->create() : User::factory()->branchAdmin($this->branch)->create();
    $html = $this->actingAs($user)->get('/admin/announcements')->assertOk()->getContent();

    $menu = app(AdminNavigation::class)->for($user);
    $all = collect($menu['main'])->merge(collect($menu['groups'])->flatten(1));
    $more = morePages($html);
    $bar = Str::betweenFirst($html, 'data-admin-bottom', '</nav>');

    expect($all->count())->toBeGreaterThan(10);
    foreach ($all as $item) {
        $place = in_array($item['key'], ['overview', 'week-board'], true) ? $bar : $more;
        expect($place)->toContain('href="'.e($item['url']).'" data-nav-item="'.$item['key'].'"');
    }

    expect($more)->not->toContain('data-nav-item="overview"')->not->toContain('data-nav-item="week-board"')
        // The current page is marked with more than a color.
        ->toMatch('#data-nav-item="announcement"\s+aria-current="page".*?an-check#s')
        ->and(substr_count($more, 'an-check'))->toBe(1);
})->with(['branch-admin', 'super-admin']);

it('shows Overview, Week board, Add, Join and More in the bottom bar, and the unread count on the bell instead of an Alerts tab', function () {
    $html = $this->actingAs(User::factory()->branchAdmin($this->branch)->create())->get('/roster')->assertOk()->getContent();
    $bar = Str::betweenFirst($html, 'data-admin-bottom', '</nav>');

    preg_match_all('#data-nav-item="([^"]+)"#', $bar, $keys);
    expect($keys[1])->toBe(['overview', 'week-board', 'add', 'join-application', 'more'])
        ->and($bar)->toContain('aria-hidden="true">Join</span>')->toContain('class="sr-only">Join applications</span>')
        ->and(Str::betweenFirst($html, 'data-admin-topbar', '</header>'))->toContain('x-ref="bell"')->toContain('x-show="unread > 0"')->toContain('data-theme-toggle');
});

it('offers a branch admin only what they may create in Add, always with Scan gear', function () {
    $admin = User::factory()->branchAdmin($this->branch)->create();
    $html = $this->actingAs($admin)->get('/admin')->assertOk()->getContent();

    expect(BranchResource::canCreate())->toBeFalse()
        ->and(addItems($html))->toContain('add:event|Event')->toContain('add:announcement|Announcement')->toContain('add:scan|Scan gear')
        ->not->toContain('add:branch|Branch')
        ->and($html)->toContain('href="'.EventResource::getUrl('create').'" data-add-item="event"')
        ->toContain('href="'.AnnouncementResource::getUrl('create').'" data-add-item="announcement"')
        ->toContain('href="'.route('equipment.scanner').'" data-add-item="scan"');

    // Every box opens for this user: no dead ends and no 403.
    foreach (app(AdminNavigation::class)->for($admin)['add'] as $item) {
        $this->get($item['url'])->assertOk();
    }
});

it('offers the super-admin Branch in Add too', function () {
    $super = User::factory()->superAdmin()->create();

    expect(addItems($this->actingAs($super)->get('/roster')->assertOk()->getContent()))
        ->toContain('add:branch|Branch')->toContain('add:scan|Scan gear');

    foreach (app(AdminNavigation::class)->for($super)['add'] as $item) {
        $this->get($item['url'])->assertOk();
    }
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
    $this->actingAs($member)->get('/dashboard')->assertOk()->assertDontSee('data-admin-nav', false)
        ->assertDontSee('data-add-item', false)->assertDontSee('admin-more', false);
    $this->get(route('equipment.scanner'))->assertOk()->assertDontSee('data-admin-nav', false)->assertDontSee('data-add-item', false);
});

it('sends guests to the login page without any nav', function () {
    $this->get('/admin/announcements')->assertRedirect('/login');
    $this->get('/login')->assertOk()->assertDontSee('data-admin-nav', false);
});

it('has no separate admin login page (removed 2026-12-09; admins sign in at /login)', function () {
    $this->get('/admin/login')->assertNotFound();
});

it('keeps the page behind still while More or Add is open', function () {
    $html = $this->actingAs(User::factory()->branchAdmin($this->branch)->create())->get('/roster')->assertOk()->getContent();

    expect($html)->toContain("classList.toggle('an-lock', dialog !== null)")
        ->and(file_get_contents(resource_path('css/admin-menu.css')))->toMatch('/html\.an-lock \{\s+overflow: hidden;/');
});
