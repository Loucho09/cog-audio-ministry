<?php

use App\Enums\DutyStatus;
use App\Models\Branch;
use App\Models\DutyAssignment;
use App\Models\DutyRole;
use App\Models\DutySwap;
use App\Models\Event;
use App\Models\User;
use App\Services\AccountSecurity;
use App\Services\DutyRosterService;
use App\Services\DutySwapService;
use App\Services\TrainingLessons;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/*
| Roster test helpers (shared by tests/Feature/Roster/*).
*/

/** Account-security helper (shared by tests/Feature/RecoveryEmail/*). */
function security(): AccountSecurity
{
    return app(AccountSecurity::class);
}

/** Training helper: passes the Stage 1 orientation through the public interface so the lessons open. */
function passOrientation(User $member): void
{
    $lessons = app(TrainingLessons::class);
    foreach (config('training.orientation_sections') as $section) {
        $lessons->markSectionRead($member, $section);
    }
    $lessons->submitOrientationQuiz($member, config('training.orientation_quiz'));
}

/** Training helper: finishes a lesson the only way a member can, by passing its server-scored questions. */
function passLesson(User $member, string $key): void
{
    app(TrainingLessons::class)->submitLessonQuiz($member, $key, config('training.lesson_quiz')[$key]);
}

/** A lesson quiz POST body with the current questions version (the guide form sends it as a hidden field). */
function quizBody(string $key, array $body): array
{
    return $body + ['version' => app(TrainingLessons::class)->questionsVersion($key)];
}

/** Reports helper (shared by tests/Feature/Reports and tests/Feature/Admin/ReportsPageTest). */
function reportDuty(Branch $branch, DutyStatus $status, ?User $user = null, ?DutyRole $role = null, ?CarbonImmutable $at = null, array $extra = []): DutyAssignment
{
    $start = $at ?? CarbonImmutable::now()->startOfMonth()->addDays(2)->setTime(9, 0);
    $event = Event::factory()->create(['branch_id' => $branch->id, 'starts_at' => $start, 'ends_at' => $start->addHours(2)]);
    $role ??= DutyRole::factory()->create(['branch_id' => $branch->id]);

    return DutyAssignment::factory()->create(array_merge([
        'event_id' => $event->id,
        'branch_id' => $branch->id,
        'duty_role_id' => $role->id,
        'user_id' => $user?->id ?? User::factory()->member($branch),
        'status' => $status,
    ], $extra));
}

function rosterEvent(string $start = '09:00', string $end = '11:00', int $quantity = 1, ?DutyRole $role = null, ?Event $like = null): array
{
    $day = Carbon::now()->addWeek()->startOfDay();
    $event = $like
        ? Event::factory()->create([
            'branch_id' => $like->branch_id,
            'starts_at' => $day->copy()->setTimeFromTimeString($start),
            'ends_at' => $day->copy()->setTimeFromTimeString($end),
        ])
        : Event::factory()->create([
            'starts_at' => $day->copy()->setTimeFromTimeString($start),
            'ends_at' => $day->copy()->setTimeFromTimeString($end),
        ]);
    $role ??= DutyRole::factory()->create(['branch_id' => $event->branch_id]);
    $event->dutySlots()->create(['duty_role_id' => $role->id, 'quantity' => $quantity]);

    return [$event, $role];
}

function rosterMember(Event $event): User
{
    return User::factory()->member($event->branch)->create();
}

function svc(): DutyRosterService
{
    return app(DutyRosterService::class);
}

function swapSvc(): DutySwapService
{
    return app(DutySwapService::class);
}

/** @return array{0: DutySwap, 1: DutyAssignment} */
function openSwap(string $start = '09:30', string $end = '11:00'): array
{
    [$event, $role] = rosterEvent($start, $end);
    $duty = DutyAssignment::factory()->create([
        'event_id' => $event->id,
        'duty_role_id' => $role->id,
        'user_id' => rosterMember($event)->id,
        'status' => DutyStatus::Accepted,
    ]);

    return [swapSvc()->offer($duty, $duty->user), $duty];
}

/** @return array{0: DutySwap, 1: DutyAssignment, 2: User} claimed swap, original duty, claimer */
function claimedSwap(string $start = '09:30', string $end = '11:00'): array
{
    [$swap, $duty] = openSwap($start, $end);
    $claimer = rosterMember($duty->event);
    swapSvc()->claim($swap, $claimer);

    return [$swap->fresh(), $duty, $claimer];
}

function branchAdminFor(DutyAssignment $duty): User
{
    return User::factory()->branchAdmin($duty->event->branch)->create();
}

function activeCount(DutyAssignment $duty): int
{
    return DutyAssignment::query()->active()
        ->where('event_id', $duty->event_id)
        ->where('duty_role_id', $duty->duty_role_id)
        ->count();
}

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind a different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

function something()
{
    // ..
}

/**
 * Only the page's <main> element, for "same page for a taken and a free address" checks: the
 * <head> and the scripts Livewire injects can differ between two requests in one test.
 */
function noLeakMain(string $html): string
{
    return preg_match('/<main\b.*<\/main>/s', $html, $m) ? $m[0] : $html;
}
