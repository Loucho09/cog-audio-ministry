<?php

use App\Models\AdminTutorialProgress;
use App\Models\Branch;
use App\Models\User;
use App\Support\AdminTutorials;
use Filament\Facades\Filament;
use Filament\Navigation\NavigationGroup;

/*
 * The admin learning center (owner's spec, 2026-12-16): a guide for every admin page, saved per admin in the database after every step,
 * resumable, replayable without losing "finished", a first-visit welcome, a help button on every page and the Guides & Tutorials page.
 */

function learnStep(string $key, int $step, int $total, array $extra = [])
{
    return test()->postJson(route('admin-learn.progress', $key), ['step' => $step, 'total' => $total] + $extra);
}

/** Walk a guide to its end the way the page does: one save per step, then "done" on the last. */
function finishGuide(string $key): void
{
    $total = AdminTutorials::stepCount($key);
    foreach (range(0, $total - 1) as $step) {
        learnStep($key, $step, $total)->assertOk();
    }
    learnStep($key, $total - 1, $total, ['done' => true])->assertOk()->assertJson(['completed' => true, 'percent' => 100]);
}

it('has a guide for every page in the admin menu, and nothing in the menu is left out', function () {
    $admin = User::factory()->superAdmin()->create();
    $this->actingAs($admin)->get('/admin/users')->assertOk();

    $menu = collect(Filament::getNavigation())
        ->flatMap(fn (NavigationGroup $group) => $group->getItems())
        ->map(fn ($item) => strtok($item->getUrl(), '?'))
        ->reject(fn ($url) => str_ends_with($url, '/admin/guides'))
        ->values();
    $guides = collect(AdminTutorials::availableFor($admin))->map(fn ($key) => AdminTutorials::url($key));

    expect($menu)->not->toBeEmpty()
        ->and($menu->diff($guides)->values()->all())->toBe([])
        ->and($guides->diff($menu)->values()->all())->toBe([]);
});

it('words every guide and every step in the language file', function () {
    foreach (AdminTutorials::keys() as $key) {
        expect(trans()->has("admin_learn.tutorials.{$key}.name"))->toBeTrue($key)
            ->and(trans()->has("admin_learn.tutorials.{$key}.about"))->toBeTrue($key)
            ->and(AdminTutorials::stepCount($key))->toBeGreaterThan(1);
        foreach (AdminTutorials::steps($key) as $step) {
            expect(trans()->has("admin_learn.tutorials.{$key}.steps.{$step['key']}.title"))->toBeTrue("{$key}.{$step['key']}")
                ->and(trans()->has("admin_learn.tutorials.{$key}.steps.{$step['key']}.body"))->toBeTrue("{$key}.{$step['key']}");
        }
    }
});

it('saves every step and picks up where the admin left off', function () {
    $this->actingAs($admin = User::factory()->superAdmin()->create());
    $total = AdminTutorials::stepCount('members');

    learnStep('members', 0, $total)->assertOk()->assertJson(['completed' => false]);
    learnStep('members', 1, $total)->assertOk();
    learnStep('members', 2, $total)->assertOk();

    $row = AdminTutorialProgress::where('user_id', $admin->id)->where('tutorial', 'members')->sole();
    expect($row->step)->toBe(2)->and($row->furthest)->toBe(3)->and($row->completed_at)->toBeNull();

    // Back one step: the place moves, how far they got does not.
    learnStep('members', 1, $total)->assertOk();
    expect($row->fresh()->step)->toBe(1)->and($row->fresh()->furthest)->toBe(3);

    $item = collect(AdminTutorials::summary($admin))->firstWhere('key', 'members');
    expect($item['status'])->toBe('in_progress')->and($item['step'])->toBe(1)->and($item['percent'])->toBeGreaterThan(0);
});

it('only marks a guide finished when the admin went through to the last step', function () {
    $this->actingAs($admin = User::factory()->superAdmin()->create());
    $total = AdminTutorials::stepCount('reports');

    learnStep('reports', $total - 1, $total, ['done' => true])->assertOk()->assertJson(['completed' => false]);
    expect(AdminTutorialProgress::where('tutorial', 'reports')->sole()->completed_at)->toBeNull();

    finishGuide('reports');
    $row = AdminTutorialProgress::where('tutorial', 'reports')->sole();
    expect($row->completed_at)->not->toBeNull()->and($row->times_completed)->toBe(1)->and($row->percent())->toBe(100);
});

it('keeps a guide finished when it is played again, and starting one guide again leaves the others alone', function () {
    $this->actingAs($admin = User::factory()->superAdmin()->create());
    finishGuide('gear');
    $total = AdminTutorials::stepCount('members');
    learnStep('members', 0, $total)->assertOk();
    learnStep('members', 1, $total)->assertOk();
    learnStep('members', 2, $total)->assertOk();

    $gear = AdminTutorialProgress::where('tutorial', 'gear')->sole();
    $finishedAt = $gear->completed_at;

    // Review gear from the start.
    learnStep('gear', 0, AdminTutorials::stepCount('gear'), ['restart' => true])->assertOk()->assertJson(['completed' => true, 'percent' => 100]);
    expect($gear->fresh()->completed_at->equalTo($finishedAt))->toBeTrue();

    // Start members again: back to the start, gear untouched.
    learnStep('members', 0, $total, ['restart' => true])->assertOk();
    expect(AdminTutorialProgress::where('tutorial', 'members')->sole()->furthest)->toBe(1)
        ->and($gear->fresh()->completed_at)->not->toBeNull();

    finishGuide('gear');
    expect($gear->fresh()->times_completed)->toBe(2);
});

it('keeps each admin to their own progress', function () {
    $branch = Branch::factory()->create();
    $one = User::factory()->superAdmin()->create();
    $two = User::factory()->branchAdmin($branch)->create();

    $this->actingAs($one);
    finishGuide('announcements');

    $this->actingAs($two);
    expect(collect(AdminTutorials::summary($two))->firstWhere('key', 'announcements')['status'])->toBe('not_started');
    learnStep('announcements', 0, AdminTutorials::stepCount('announcements'))->assertOk();

    expect(AdminTutorialProgress::where('user_id', $one->id)->sole()->completed_at)->not->toBeNull()
        ->and(AdminTutorialProgress::where('user_id', $two->id)->sole()->completed_at)->toBeNull();
});

it('refuses guests, members, unknown guides and pages the admin cannot open', function () {
    $branch = Branch::factory()->create();

    learnStep('members', 0, 3)->assertUnauthorized();

    $this->actingAs(User::factory()->member($branch)->create());
    learnStep('members', 0, 3)->assertForbidden();
    $this->post(route('admin-learn.welcome'))->assertForbidden();
    $this->post(route('admin-learn.restart-all'))->assertForbidden();

    $this->actingAs(User::factory()->branchAdmin($branch)->create());
    learnStep('nope', 0, 3)->assertNotFound();
    learnStep('branches', 0, 3)->assertForbidden();
    learnStep('members', -1, 3)->assertUnprocessable();
    expect(AdminTutorialProgress::count())->toBe(0);
});

it('shows the welcome once, and Start guided tour opens the first guide as a walkthrough', function () {
    $this->actingAs($admin = User::factory()->superAdmin()->create());

    $this->get('/admin')->assertOk()->assertSee('data-admin-welcome', false)->assertSee('data-welcome-start', false);

    $this->post(route('admin-learn.welcome'), ['start' => 1])
        ->assertRedirect(AdminTutorials::url('overview', ['learn' => 'overview', 'from' => 'start', 'chain' => 'next']));

    expect($admin->fresh()->admin_welcome_at)->not->toBeNull();
    $this->get('/admin')->assertOk()->assertDontSee('data-admin-welcome', false);
});

it('lets the admin skip the welcome and explore on their own', function () {
    $this->actingAs($admin = User::factory()->superAdmin()->create());

    $this->post(route('admin-learn.welcome'))->assertRedirect(url('/admin'));
    expect($admin->fresh()->admin_welcome_at)->not->toBeNull();
});

it('restarts the whole walkthrough without taking away finished guides', function () {
    $this->actingAs($admin = User::factory()->superAdmin()->create(['admin_welcome_at' => now()]));
    finishGuide('skills');
    learnStep('supplies', 2, AdminTutorials::stepCount('supplies'))->assertOk();

    $this->post(route('admin-learn.restart-all'))
        ->assertRedirect(AdminTutorials::url('overview', ['learn' => 'overview', 'from' => 'start', 'chain' => 'every']));

    expect(AdminTutorialProgress::where('tutorial', 'skills')->sole()->completed_at)->not->toBeNull()
        ->and(AdminTutorialProgress::where('tutorial', 'supplies')->sole()->furthest)->toBe(0);
});

it('lists every guide with its status and progress on Guides & Tutorials', function () {
    $this->actingAs($admin = User::factory()->superAdmin()->create(['admin_welcome_at' => now()]));
    finishGuide('training');
    learnStep('gallery', 1, AdminTutorials::stepCount('gallery'))->assertOk();

    $page = $this->get('/admin/guides')->assertOk();
    foreach (AdminTutorials::availableFor($admin) as $key) {
        $page->assertSee('data-guide="'.$key.'"', false);
    }
    $page->assertSee('data-status="completed"', false)
        ->assertSee('data-status="in_progress"', false)
        ->assertSee('data-status="not_started"', false)
        ->assertSee('data-guide-action="review"', false)
        ->assertSee('data-guide-action="resume"', false)
        ->assertSee(route('admin-learn.restart-all'), false)
        // The Filament page has no Tailwind: the search icon is sized by admin-learn.css, not by h-5 w-5 (it once filled the screen).
        ->assertSee('class="al-search-icon"', false);
});

it('hides Branches from a branch admin\'s guides', function () {
    $this->actingAs($admin = User::factory()->branchAdmin(Branch::factory()->create())->create(['admin_welcome_at' => now()]));

    expect(AdminTutorials::availableFor($admin))->not->toContain('branches')->toContain('members');
    $this->get('/admin/guides')->assertOk()->assertDontSee('data-guide="branches"', false);
});

it('puts the How to use this page button and the page guide on admin pages', function (string $path, string $key) {
    $this->actingAs(User::factory()->branchAdmin(Branch::factory()->create())->create(['admin_welcome_at' => now()]));

    $html = $this->get($path)->assertOk()->assertSee('data-admin-help', false)->getContent();
    preg_match('/data-admin-learn="([^"]+)"/', $html, $match);
    $config = json_decode(base64_decode($match[1] ?? ''), true);

    expect($config['key'] ?? null)->toBe($key)
        ->and($config['here'])->toBeTrue()
        ->and($config['steps'])->toHaveCount(AdminTutorials::stepCount($key))
        ->and($config['saveUrl'])->toBe(route('admin-learn.progress', $key));
})->with([
    'overview' => ['/admin', 'overview'],
    'members list' => ['/admin/users', 'members'],
    'reports' => ['/admin/reports', 'reports'],
    'week board' => ['/roster', 'week-board'],
]);

it('keeps the help button off member pages', function () {
    $this->actingAs(User::factory()->member(Branch::factory()->create())->create())
        ->get('/dashboard')
        ->assertOk()
        ->assertDontSee('data-admin-help', false)
        ->assertDontSee('data-admin-learn', false);
});

it('keeps the main guide button readable inside the admin menu', function () {
    // The menu carries .cog-admin-home, whose link reset (a { color: inherit }) once made "Resume tutorial" navy on navy.
    $css = file_get_contents(resource_path('css/admin-learn.css'));

    expect($css)->toContain(".al-btn.al-btn-main {\n    color: rgb(var(--color-surface));")
        ->and(file_get_contents(resource_path('css/filament/admin-home.css')))->toContain(".cog-admin-home a {\n    color: inherit;");
});

it('puts the help button in with the bell so the PC bar keeps one row', function () {
    // As its own item in the PC bar's three-column grid, the help button pushed the bell and photo onto a second row, over the page.
    $this->actingAs(User::factory()->superAdmin()->create(['admin_welcome_at' => now()]));

    $html = $this->get('/admin')->assertOk()->getContent();
    $tools = substr($html, strpos($html, 'class="an-tools"'));

    expect($tools)->toContain('data-admin-help')
        ->and(strpos($tools, 'data-admin-help'))->toBeLessThan(strpos($tools, 'data-user-menu-button'));
});
