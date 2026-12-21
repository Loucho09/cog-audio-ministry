<?php

use App\Filament\Pages\TrainingProgress;
use App\Models\Branch;
use App\Models\LessonProgress;
use App\Models\TrainingLesson;
use App\Models\User;
use App\Services\TrainingLessons;
use App\Services\TrainingProgressReport;
use Database\Seeders\TrainingContentSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

/*
 * Admin "Training progress" (v2 slice 3): read-only, own branch for branch-admins, every branch for the super-admin.
 * Tests call TrainingProgressReport (members / row / summary / detail) and the Filament page.
 */

beforeEach(function () {
    $this->branch = Branch::factory()->create(['name' => 'Home branch']);
    $this->other = Branch::factory()->create(['name' => 'Other branch']);
    $this->admin = User::factory()->branchAdmin($this->branch)->create(['name' => 'Admin']); // admins train too, so they are listed
    $this->super = User::factory()->superAdmin()->create();
    $this->report = app(TrainingProgressReport::class);
    $this->total = count(config('training.lessons'));
});

/** @return array<string, array<string, mixed>> member name => row */
function progressRows(User $viewer, ?int $branchId = null, ?string $status = null): array
{
    $report = app(TrainingProgressReport::class);

    return $report->members($viewer, $branchId, $status)->get()->mapWithKeys(fn (User $u) => [$u->name => $report->row($u)])->all();
}

function readOrientation(User $member, int $sections): void
{
    foreach (array_slice(config('training.orientation_sections'), 0, $sections) as $section) {
        app(TrainingLessons::class)->markSectionRead($member, $section);
    }
}

it('counts orientation, lessons, quizzes and status for each member', function () {
    $fresh = User::factory()->member($this->branch)->create(['name' => 'Fresh']);
    $reading = User::factory()->member($this->branch)->create(['name' => 'Reading']);
    readOrientation($reading, 2);
    $partway = User::factory()->member($this->branch)->create(['name' => 'Partway']);
    passOrientation($partway);
    passLesson($partway, 'mic');
    app(TrainingLessons::class)->complete($partway, 'gain', 70); // practice only: not done
    $done = User::factory()->member($this->branch)->create(['name' => 'Done']);
    passOrientation($done);
    foreach (array_keys(config('training.lessons')) as $key) {
        passLesson($done, $key);
    }

    $rows = progressRows($this->admin);

    expect($rows['Fresh'])->toMatchArray(['status' => 'not_started', 'orientation_read' => 0, 'done' => 0, 'quizzes' => 0, 'percent' => 0, 'last_activity' => null])
        ->and($rows['Reading'])->toMatchArray(['status' => 'in_progress', 'orientation_read' => 2, 'orientation_passed' => false, 'done' => 0])
        ->and($rows['Partway'])->toMatchArray(['status' => 'in_progress', 'orientation_passed' => true, 'orientation_score' => 100, 'done' => 1, 'quizzes' => 1, 'total' => $this->total])
        ->and($rows['Partway']['percent'])->toBe(intdiv(200, 1 + $this->total))
        ->and($rows['Partway']['last_activity'])->not->toBeNull()
        ->and($rows['Done'])->toMatchArray(['status' => 'finished', 'done' => $this->total, 'quizzes' => $this->total, 'percent' => 100]);

    expect(array_keys(progressRows($this->admin, status: 'not_started')))->toEqualCanonicalizing(['Fresh', 'Admin'])
        ->and(array_keys(progressRows($this->admin, status: 'in_progress')))->toEqualCanonicalizing(['Reading', 'Partway'])
        ->and(array_keys(progressRows($this->admin, status: 'finished')))->toBe(['Done']);

    expect($this->report->summary($this->admin))->toBe([
        'members' => 5, 'started' => 3, 'finished' => 1,
        'average' => (int) round((0 + 0 + 0 + intdiv(200, 1 + $this->total) + 100) / 5),
    ]);
});

it('counts published lessons only, like the member hub', function () {
    $this->seed(TrainingContentSeeder::class);
    $member = User::factory()->member($this->branch)->create(['name' => 'Ana']);
    passOrientation($member);
    passLesson($member, 'mic');
    passLesson($member, 'gain');
    TrainingLesson::where('key', 'mic')->update(['published' => false]);

    $row = progressRows($this->admin)['Ana'];
    $detail = $this->report->detail($this->admin, $member);

    expect($row)->toMatchArray(['done' => 1, 'quizzes' => 1, 'total' => $this->total - 1])
        ->and($detail['lessons']->keys())->not->toContain('mic')
        ->and($detail['lessons']['gain']['quiz_score'])->toBe(100)
        ->and($detail['lessons']['gain']['quiz_passed_at'])->not->toBeNull();
});

it('lists members and branch admins once each, never another branch\'s admin or a plain super-admin', function () {
    User::factory()->member($this->branch)->create(['name' => 'Ana']);
    User::factory()->member($this->branch)->create(['name' => 'Both'])->assignRole('branch-admin');
    User::factory()->branchAdmin($this->other)->create(['name' => 'Other Admin']);

    expect(array_keys(progressRows($this->admin)))->toEqualCanonicalizing(['Admin', 'Ana', 'Both'])
        ->and(progressRows($this->admin))->toHaveCount(3)
        ->and($this->report->members($this->admin)->count())->toBe(3) // the two-role account is one row
        ->and(array_keys(progressRows($this->super)))->toEqualCanonicalizing(['Admin', 'Ana', 'Both', 'Other Admin']);
});

it('ignores rows of unpublished lessons for status and last activity', function () {
    $this->seed(TrainingContentSeeder::class);
    $member = User::factory()->member($this->branch)->create(['name' => 'Ana']);
    LessonProgress::forceCreate(['user_id' => $member->id, 'branch_id' => $this->branch->id, 'lesson' => 'mic', 'best_score' => 50]);
    TrainingLesson::where('key', 'mic')->update(['published' => false]);

    expect(progressRows($this->admin)['Ana'])->toMatchArray(['status' => 'not_started', 'last_activity' => null])
        ->and(array_keys(progressRows($this->admin, status: 'not_started')))->toContain('Ana');
});

it('filters finished and in progress against published lessons only', function () {
    $this->seed(TrainingContentSeeder::class);
    $keys = TrainingLesson::where('key', '!=', 'mic')->pluck('key');
    $finisher = User::factory()->member($this->branch)->create(['name' => 'Finisher']);
    passOrientation($finisher);
    $keys->each(fn (string $key) => passLesson($finisher, $key));
    $micOnly = User::factory()->member($this->branch)->create(['name' => 'Mic Only']);
    passOrientation($micOnly);
    passLesson($micOnly, 'mic');
    TrainingLesson::where('key', 'mic')->update(['published' => false]);

    expect(array_keys(progressRows($this->admin, status: 'finished')))->toBe(['Finisher'])
        ->and(array_keys(progressRows($this->admin, status: 'in_progress')))->toBe(['Mic Only'])
        ->and($this->report->summary($this->admin))->toMatchArray(['members' => 3, 'started' => 2, 'finished' => 1]);
});

it('keeps a branch-admin to their own branch, even with another branch id', function () {
    User::factory()->member($this->branch)->create(['name' => 'Mine']);
    $theirs = User::factory()->member($this->other)->create(['name' => 'Theirs']);
    passOrientation($theirs);

    expect(array_keys(progressRows($this->admin)))->toEqualCanonicalizing(['Admin', 'Mine'])
        ->and(progressRows($this->admin, $this->other->id))->toBe([])
        ->and($this->report->summary($this->admin, $this->other->id))->toBe(['members' => 0, 'started' => 0, 'finished' => 0, 'average' => 0]);

    expect(fn () => $this->report->detail($this->admin, $theirs))->toThrow(AuthorizationException::class);
});

it('shows the super-admin every branch and narrows by branch', function () {
    User::factory()->member($this->branch)->create(['name' => 'Mine']);
    User::factory()->member($this->other)->create(['name' => 'Theirs']);

    expect(array_keys(progressRows($this->super)))->toEqualCanonicalizing(['Admin', 'Mine', 'Theirs'])
        ->and(array_keys(progressRows($this->super, $this->other->id)))->toBe(['Theirs'])
        ->and(progressRows($this->super, 999999))->toBe([]) // a branch id that does not exist: no rows, no error
        ->and($this->report->summary($this->super, 999999))->toBe(['members' => 0, 'started' => 0, 'finished' => 0, 'average' => 0]);

    Livewire::actingAs($this->super)->test(TrainingProgress::class)
        ->set('tableFilters.branch.value', '999999')
        ->assertOk()
        ->assertCountTableRecords(0);
});

it('refuses members and admins without a branch', function () {
    $member = User::factory()->member($this->branch)->create();
    $loose = User::factory()->create();
    $loose->assignRole('branch-admin');

    expect(fn () => $this->report->members($member))->toThrow(AuthorizationException::class)
        ->and(fn () => $this->report->summary($loose))->toThrow(AuthorizationException::class);
});

it('returns zeros for an empty branch without dividing by zero', function () {
    $empty = Branch::factory()->create();

    expect($this->report->summary($this->super, $empty->id))->toBe(['members' => 0, 'started' => 0, 'finished' => 0, 'average' => 0]);
});

it('uses the same number of queries for 3 or 20 members', function () {
    $count = function (int $members): int {
        User::query()->whereHas('roles', fn ($q) => $q->where('name', 'member'))->delete();
        foreach (User::factory()->count($members)->member($this->branch)->create() as $member) {
            passOrientation($member);
            passLesson($member, 'mic');
        }
        $report = app(TrainingProgressReport::class); // fresh: the lesson list is read inside the counted block
        DB::flushQueryLog();
        DB::enableQueryLog();
        $report->members($this->admin)->paginate(25)->each(fn (User $u) => $report->row($u));
        $report->summary($this->admin);
        $queries = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $queries;
    };

    $count(1); // warm-up: role and permission caches load once per test
    expect($count(20))->toBe($count(3));
});

it('renders the page with the same number of queries for 3 or 20 members', function () {
    $count = function (int $members): int {
        User::query()->whereHas('roles', fn ($q) => $q->where('name', 'member'))->delete();
        foreach (User::factory()->count($members)->member($this->branch)->create() as $member) {
            passOrientation($member);
            passLesson($member, 'mic');
        }
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->actingAs($this->admin)->get(TrainingProgress::getUrl())->assertOk();
        $queries = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $queries;
    };

    $count(1);
    expect($count(20))->toBe($count(3));
});

it('opens the page for both admin roles and keeps members and guests out', function () {
    $this->get(TrainingProgress::getUrl())->assertRedirect();
    $this->actingAs(User::factory()->member($this->branch)->create())->get(TrainingProgress::getUrl())
        ->assertRedirect()->assertDontSee('Training progress'); // members are sent away from /admin

    $this->actingAs($this->admin)->get(TrainingProgress::getUrl())->assertOk()->assertSee('Training progress');
    $this->actingAs($this->super)->get(TrainingProgress::getUrl())->assertOk();
});

it('shows a branch-admin their branch with the summary, and no other branch', function () {
    $mine = User::factory()->member($this->branch)->create(['name' => 'Mine Person']);
    passOrientation($mine);
    $theirs = User::factory()->member($this->other)->create(['name' => 'Theirs Person']);

    $this->actingAs($this->admin)->get(TrainingProgress::getUrl())->assertOk()
        ->assertSee('Mine Person')
        ->assertDontSee('Theirs Person')
        ->assertSee('data-summary-box="members"', false)
        ->assertSee('Passed, 100%');

    $page = Livewire::actingAs($this->admin)->test(TrainingProgress::class)
        ->assertCanSeeTableRecords([$mine])
        ->assertCanNotSeeTableRecords([$theirs])
        ->set('tableFilters.branch.value', (string) $this->other->id) // the filter is super-admin only; a tampered value changes nothing
        ->assertCanSeeTableRecords([$mine])
        ->assertCanNotSeeTableRecords([$theirs]);

    // A crafted request for another branch's member: the record is not in the table query, so nothing opens.
    $page->call('mountTableAction', 'details', (string) $theirs->getKey())
        ->assertTableActionNotMounted('details')
        ->assertDontSee('Theirs Person');
});

it('filters by branch and status, searches by name, and pages', function () {
    $ana = User::factory()->member($this->branch)->create(['name' => 'Ana Started']);
    readOrientation($ana, 1);
    $ben = User::factory()->member($this->other)->create(['name' => 'Ben Fresh']);
    User::factory()->count(30)->member($this->other)->create();

    Livewire::actingAs($this->super)->test(TrainingProgress::class)
        ->assertCountTableRecords(33) // 32 members + the branch admin
        ->filterTable('branch', $this->other->id)
        ->assertCountTableRecords(31)
        ->assertCanNotSeeTableRecords([$ana])
        ->resetTableFilters()
        ->filterTable('status', 'in_progress')
        ->assertCanSeeTableRecords([$ana])
        ->assertCountTableRecords(1)
        ->resetTableFilters()
        ->searchTable('Ben Fresh')
        ->assertCanSeeTableRecords([$ben])
        ->assertCountTableRecords(1);
});

it('sorts by last training, never-started last when newest first', function () {
    $older = User::factory()->member($this->branch)->create(['name' => 'Older']);
    $this->travelTo(now()->subDays(3), fn () => passOrientation($older));
    $newer = User::factory()->member($this->branch)->create(['name' => 'Newer']);
    passOrientation($newer);
    $fresh = User::factory()->member($this->branch)->create(['name' => 'Fresh']);

    Livewire::actingAs($this->admin)->test(TrainingProgress::class)
        ->assertCanSeeTableRecords([$newer, $older, $fresh], inOrder: true) // default: newest first
        ->sortTable('training_last_activity', 'desc')
        ->assertCanSeeTableRecords([$newer, $older, $fresh], inOrder: true)
        ->sortTable('training_last_activity', 'asc')
        ->assertCanSeeTableRecords([$fresh, $older, $newer], inOrder: true);
});

it('pages through many never-started members without repeating or skipping anyone', function () {
    User::factory()->count(30)->member($this->branch)->create();
    $all = User::query()->whereHas('roles', fn ($q) => $q->whereIn('name', ['member', 'branch-admin']))->orderBy('id')->pluck('id')->all();

    $page = Livewire::actingAs($this->admin)->test(TrainingProgress::class)->set('tableRecordsPerPage', 25);
    $first = $page->instance()->getTableRecords()->pluck('id')->all();
    $second = $page->call('gotoPage', 2)->instance()->getTableRecords()->pluck('id')->all();

    expect($all)->toHaveCount(31)
        ->and($first)->toBe(array_slice($all, 0, 25)) // ties on "never" fall back to account order
        ->and($second)->toBe(array_slice($all, 25))
        ->and(array_intersect($first, $second))->toBe([]);
});

it('shows one member\'s lessons in the detail modal, without quiz content', function () {
    $member = User::factory()->member($this->branch)->create(['name' => 'Ana']);
    passOrientation($member);
    passLesson($member, 'mic');

    Livewire::actingAs($this->admin)->test(TrainingProgress::class)
        ->mountTableAction('details', $member)
        ->assertMountedActionModalSeeHtml('data-detail-lesson="mic"')
        ->assertMountedActionModalSee('Passed on '.now()->translatedFormat('M j, Y'))
        ->assertMountedActionModalDontSee(app(TrainingLessons::class)->questions('mic')[0]['q']);
});

it('has no edit, delete or create actions', function () {
    $member = User::factory()->member($this->branch)->create();

    Livewire::actingAs($this->super)->test(TrainingProgress::class)
        ->assertTableActionDoesNotExist('edit')
        ->assertTableActionDoesNotExist('delete')
        ->assertTableBulkActionDoesNotExist('delete');

    expect(LessonProgress::count())->toBe(0)->and($member->exists)->toBeTrue();
});
