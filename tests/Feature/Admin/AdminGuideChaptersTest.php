<?php

use App\Models\AdminTutorialProgress;
use App\Models\Branch;
use App\Models\User;
use App\Support\AdminTutorials;

/*
 * Chapters for the busy admin pages (owner's spec, 2026-12-16): task-based chapters that open on their own
 * (Guides & Tutorials → Week board → How to add spots), each with its own saved progress, without restarting the page's whole guide
 * or the full walkthrough. Guides only show forms to point at them: they never save, send or delete anything.
 */

function chapterStep(string $unit, int $step, int $total, array $extra = [])
{
    return test()->postJson(route('admin-learn.progress', $unit), ['step' => $step, 'total' => $total] + $extra);
}

function finishChapter(string $unit): void
{
    [$key, $chapter] = AdminTutorials::split($unit);
    $total = AdminTutorials::stepCount($key, $chapter);
    foreach (range(0, $total - 1) as $step) {
        chapterStep($unit, $step, $total)->assertOk();
    }
    chapterStep($unit, $total - 1, $total, ['done' => true])->assertOk()->assertJson(['completed' => true]);
}

function pageGuide(string $html): array
{
    preg_match('/data-admin-learn="([^"]+)"/', $html, $match);

    return json_decode(base64_decode($match[1] ?? ''), true) ?? [];
}

it('splits the busy pages into the chapters the owner asked for, and keeps simple pages short', function () {
    expect(AdminTutorials::chapters('week-board'))->toBe(['basics', 'month', 'event', 'regulars', 'spots', 'manage', 'review'])
        ->and(AdminTutorials::chapters('members'))->toContain('basics', 'add', 'sign-in', 'edit', 'import')
        ->and(AdminTutorials::chapters('reports'))->not->toBe([])
        ->and(AdminTutorials::chapters('app-versions'))->not->toBe([])
        ->and(AdminTutorials::chapters('skills'))->toBe([])
        ->and(AdminTutorials::chapterName('week-board', 'spots'))->toBe('How to add spots');
});

it('words every chapter and every chapter step', function () {
    foreach (AdminTutorials::keys() as $key) {
        foreach (AdminTutorials::chapters($key) as $chapter) {
            expect(trans()->has("admin_learn.tutorials.{$key}.chapters.{$chapter}.name"))->toBeTrue("{$key}.{$chapter}")
                ->and(AdminTutorials::stepCount($key, $chapter))->toBeGreaterThan(1);
            foreach (AdminTutorials::steps($key, $chapter) as $step) {
                $words = $chapter === 'basics' ? "admin_learn.tutorials.{$key}.steps.{$step['key']}" : "admin_learn.tutorials.{$key}.chapters.{$chapter}.steps.{$step['key']}";
                expect(trans()->has("{$words}.title"))->toBeTrue("{$key}.{$chapter}.{$step['key']}")
                    ->and(trans()->has("{$words}.body"))->toBeTrue("{$key}.{$chapter}.{$step['key']}");
            }
        }
    }
});

it('only ever opens a sheet to show it, never presses save, send or delete', function () {
    foreach (AdminTutorials::keys() as $key) {
        foreach (AdminTutorials::chapters($key) ?: ['basics'] as $chapter) {
            foreach (AdminTutorials::steps($key, $chapter) as $step) {
                if ($step['open'] === null) {
                    continue;
                }
                expect($step['open'])->toBeIn(['sheet:create-month', 'sheet:add-event', 'click:.rx-spot-btn']);
            }
        }
    }
});

it('opens one chapter directly from its own address, on its page', function () {
    $this->actingAs(User::factory()->branchAdmin(Branch::factory()->create())->create(['admin_welcome_at' => now()]));

    $url = AdminTutorials::unitUrl('week-board.spots', ['from' => 'start']);
    expect($url)->toContain('learn=week-board')->toContain('chapter=spots');

    $config = pageGuide($this->get($url)->assertOk()->getContent());
    expect($config['unit'])->toBe('week-board.spots')
        ->and($config['chapter'])->toBe('spots')
        ->and($config['steps'])->toHaveCount(AdminTutorials::stepCount('week-board', 'spots'))
        ->and($config['saveUrl'])->toBe(route('admin-learn.progress', 'week-board.spots'))
        ->and(collect($config['chapters'])->pluck('unit')->all())->toBe(AdminTutorials::unitsOf(auth()->user(), 'week-board'))
        ->and(collect($config['chapters'])->every(fn ($c) => $c['here'] && $c['steps'] !== []))->toBeTrue();
});

it('runs the Add a member chapter on the add page', function () {
    $this->actingAs(User::factory()->superAdmin()->create(['admin_welcome_at' => now()]));

    $html = $this->get(AdminTutorials::unitUrl('members.add', ['from' => 'start']))->assertOk()->assertSee('data-member-section="profile"', false)->getContent();
    $config = pageGuide($html);

    expect($config['unit'])->toBe('members.add')
        ->and($config['steps'])->toHaveCount(AdminTutorials::stepCount('members', 'add'))
        ->and(collect($config['chapters'])->firstWhere('chapter', 'sign-in')['here'])->toBeFalse();
});

it('saves each chapter on its own, so replaying one never resets another', function () {
    $this->actingAs($admin = User::factory()->superAdmin()->create());

    finishChapter('week-board.month');
    $total = AdminTutorials::stepCount('week-board', 'spots');
    chapterStep('week-board.spots', 2, $total)->assertOk();

    // Playing the basics again from the start, and the month chapter again, leave spots where it was.
    chapterStep('week-board', 0, AdminTutorials::stepCount('week-board'), ['restart' => true])->assertOk();
    chapterStep('week-board.month', 0, AdminTutorials::stepCount('week-board', 'month'), ['restart' => true])->assertOk();

    $rows = AdminTutorialProgress::query()->where('user_id', $admin->id)->get()->keyBy('tutorial');
    expect($rows['week-board.spots']->step)->toBe(2)
        ->and($rows['week-board.month']->completed_at)->not->toBeNull()
        ->and($rows['week-board.month']->times_completed)->toBe(1);

    $item = AdminTutorials::summaryOf($admin, 'week-board');
    expect($item['status'])->toBe('in_progress')
        ->and($item['resume'])->toBe('week-board')
        ->and(collect($item['chapters'])->firstWhere('key', 'spots')['status'])->toBe('in_progress')
        ->and($item['percent'])->toBeGreaterThan(0)->toBeLessThan(100);
});

it('counts a busy page finished only when every chapter is', function () {
    $this->actingAs($admin = User::factory()->superAdmin()->create());

    foreach (AdminTutorials::unitsOf($admin, 'reports') as $unit) {
        expect(AdminTutorials::summaryOf($admin, 'reports')['status'])->not->toBe('completed');
        finishChapter($unit);
    }

    expect(AdminTutorials::summaryOf($admin, 'reports'))->toMatchArray(['status' => 'completed', 'percent' => 100]);
});

it('goes through the chapters in the full walkthrough, skipping finished ones', function () {
    $this->actingAs($admin = User::factory()->superAdmin()->create());

    expect(AdminTutorials::nextInWalkthrough($admin, 'week-board', 'next'))->toBe('week-board.month');
    finishChapter('week-board.month');
    expect(AdminTutorials::nextInWalkthrough($admin, 'week-board', 'next'))->toBe('week-board.event')
        ->and(AdminTutorials::nextInWalkthrough($admin, 'week-board', 'every'))->toBe('week-board.month')
        ->and(AdminTutorials::nextInWalkthrough($admin, 'week-board.review', 'every'))->toBe(AdminTutorials::unitsOf($admin, 'join-applications')[0]);
});

it('refuses unknown chapters and chapters the admin cannot use', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    chapterStep('week-board.nope', 0, 3)->assertNotFound();
    chapterStep('week-board.basics', 0, 3)->assertNotFound();
    chapterStep('skills.basics', 0, 3)->assertNotFound();

    $this->actingAs(User::factory()->branchAdmin(Branch::factory()->create())->create());
    chapterStep('app-versions.release', 0, 3)->assertForbidden();
});

it('lists each chapter with its own link on Guides & Tutorials and in the help panel', function () {
    $this->actingAs(User::factory()->branchAdmin(Branch::factory()->create())->create(['admin_welcome_at' => now()]));

    $this->get('/admin/guides')->assertOk()
        ->assertSee('data-chapter="spots"', false)
        ->assertSee('How to add spots')
        ->assertSee(e(AdminTutorials::unitUrl('week-board.spots', ['from' => 'start'])), false);

    $this->get('/roster')->assertOk()
        ->assertSee('data-help-chapters', false)
        ->assertSee('data-learn-chapter="spots"', false);
});

it('keeps old links and saved progress of a page guide working as its first chapter', function () {
    $this->actingAs($admin = User::factory()->superAdmin()->create());
    chapterStep('week-board', 1, AdminTutorials::stepCount('week-board'))->assertOk();

    expect(AdminTutorials::unit('week-board', 'basics'))->toBe('week-board')
        ->and(AdminTutorials::unitUrl('week-board'))->toBe(AdminTutorials::url('week-board', ['learn' => 'week-board']))
        ->and(collect(AdminTutorials::summaryOf($admin, 'week-board')['chapters'])->firstWhere('key', 'basics')['status'])->toBe('in_progress');
});
