<?php

namespace App\Services;

use App\Models\LessonProgress;
use App\Models\OrientationProgress;
use App\Models\TrainingCertificate;
use App\Models\TrainingPracticalConfirmation;
use App\Models\User;
use App\Support\Lesson;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Read-only training progress for admins (v2 slice 3, brain/Features/virtual-basic-training.md). Rows are member and
 * branch-admin accounts (admins train too),
 * scoped by User::visibleTo (BelongsToBranch): a branch-admin sees their own branch only, the super-admin every branch.
 * Totals use the published lessons only, like the member hub. Aggregates are correlated subqueries, so one page of any
 * size is one query. Never returns quiz questions or answers.
 *
 * Status: not_started = no orientation row and no saved published lesson; finished = orientation passed and every
 * published lesson done (needs at least one published lesson); in_progress = everything else.
 *
 * Certificate (slice 4, display only; TrainingCertificates decides issuing): issued / revoked from the certificate row;
 * ready = orientation passed and every published lesson's questions passed, no certificate yet (waiting for the practical);
 * none = not there yet.
 */
class TrainingProgressReport
{
    public const STATUSES = ['not_started', 'in_progress', 'finished'];

    /** @var list<string>|null */
    private ?array $keys = null;

    public function __construct(private TrainingLessons $lessons) {}

    /**
     * Member and branch-admin accounts the viewer may see, with the training aggregates as extra columns (read them through row()).
     * A branch id outside the viewer's scope gives no rows (the filter only narrows the scope).
     *
     * @throws AuthorizationException when the viewer is not an admin
     */
    public function members(User $viewer, ?int $branchId = null, ?string $status = null): Builder
    {
        Gate::forUser($viewer)->authorize('viewAny', LessonProgress::class);

        $keys = $this->publishedKeys();
        $total = count($keys);
        $lessons = fn () => LessonProgress::query()->whereColumn('lesson_progress.user_id', 'users.id')->whereIn('lesson', $keys);
        $orientation = fn () => OrientationProgress::query()->whereColumn('orientation_progress.user_id', 'users.id');
        // Published lessons only, so last activity agrees with the status (an unpublished lesson's row never counts).
        $lessonLast = $total === 0 ? 'null' : '(select max(updated_at) from lesson_progress where lesson_progress.user_id = users.id and lesson_progress.lesson in ('.implode(',', array_fill(0, $total, '?')).'))';
        $orientationLast = '(select max(updated_at) from orientation_progress where orientation_progress.user_id = users.id)';

        $started = fn (Builder $q) => $q->where(fn (Builder $w) => $w->whereExists($orientation())->orWhereExists($lessons()));
        $finished = fn (Builder $q) => $total === 0
            ? $q->whereRaw('1 = 0')
            : $q->whereExists($orientation()->whereNotNull('completed_at'))
                ->where($lessons()->whereNotNull('completed_at')->selectRaw('count(*)'), '>=', $total);
        $notFinished = fn (Builder $q) => $total === 0 ? $q : $q->where(fn (Builder $w) => $w
            ->whereNotExists($orientation()->whereNotNull('completed_at'))
            ->orWhere($lessons()->whereNotNull('completed_at')->selectRaw('count(*)'), '<', $total));

        return User::query()
            ->visibleTo($viewer)
            // Admins train too. Not ->role(): that throws before the role exists. whereHas = one row per user.
            ->whereHas('roles', fn (Builder $q) => $q->whereIn('name', ['member', 'branch-admin']))
            ->when($branchId, fn (Builder $q, int $id) => $q->where('users.branch_id', $id))
            ->when($status === 'not_started', fn (Builder $q) => $q->whereNotExists($orientation())->whereNotExists($lessons()))
            ->when($status === 'in_progress', fn (Builder $q) => $notFinished($started($q)))
            ->when($status === 'finished', $finished)
            ->with(['branch:id,name', 'roles:id,name']) // roles: the certificate actions check them per row
            ->select('users.*')
            ->selectSub($lessons()->selectRaw('count(*)'), 'training_rows')
            ->selectSub($lessons()->whereNotNull('completed_at')->selectRaw('count(*)'), 'training_done')
            ->selectSub($lessons()->whereNotNull('quiz_passed_at')->selectRaw('count(*)'), 'training_quizzes')
            ->selectSub($orientation()->select('id'), 'orientation_id')
            ->selectSub($orientation()->select('sections_read'), 'orientation_sections')
            ->selectSub($orientation()->select('best_score'), 'orientation_score')
            ->selectSub($orientation()->select('completed_at'), 'orientation_passed_at')
            ->selectSub(TrainingPracticalConfirmation::query()->whereColumn('training_practical_confirmations.user_id', 'users.id')->whereNull('revoked_at')->select('confirmed_at'), 'practical_confirmed_at')
            ->selectSub(TrainingCertificate::query()->whereColumn('training_certificates.user_id', 'users.id')->select('id'), 'certificate_id')
            ->selectSub(TrainingCertificate::query()->whereColumn('training_certificates.user_id', 'users.id')->select('revoked_at'), 'certificate_revoked_at')
            // Portable "greatest, ignoring nulls" (SQLite has no GREATEST; MySQL's returns null when one side is null).
            ->selectRaw("CASE WHEN {$lessonLast} IS NULL THEN {$orientationLast} WHEN {$orientationLast} IS NULL OR {$lessonLast} > {$orientationLast} THEN {$lessonLast} ELSE {$orientationLast} END AS training_last_activity", $total === 0 ? [] : [...$keys, ...$keys, ...$keys]);
    }

    /**
     * One display row from a members() record. No queries.
     *
     * @return array{status: string, orientation_read: int, orientation_total: int, orientation_passed: bool, orientation_score: ?int, orientation_passed_at: ?Carbon, done: int, total: int, quizzes: int, percent: int, last_activity: ?Carbon, certificate: 'none'|'ready'|'issued'|'revoked', practical_confirmed: bool}
     */
    public function row(User $member): array
    {
        $total = count($this->publishedKeys());
        $done = (int) $member->getAttribute('training_done');
        $passed = $member->getAttribute('orientation_passed_at') !== null;
        $started = $member->getAttribute('orientation_id') !== null || (int) $member->getAttribute('training_rows') > 0;
        $sections = json_decode((string) $member->getAttribute('orientation_sections'), true);
        $last = $member->getAttribute('training_last_activity');
        $score = $member->getAttribute('orientation_score');
        $quizzes = (int) $member->getAttribute('training_quizzes');

        return [
            'status' => ! $started ? 'not_started' : ($passed && $total > 0 && $done >= $total ? 'finished' : 'in_progress'),
            'orientation_read' => is_array($sections) ? count($sections) : 0,
            'orientation_total' => count(config('training.orientation_sections')),
            'orientation_passed' => $passed,
            'orientation_score' => $score !== null ? (int) $score : null,
            'orientation_passed_at' => $passed ? Carbon::parse($member->getAttribute('orientation_passed_at')) : null,
            'done' => $done,
            'total' => $total,
            'quizzes' => $quizzes,
            // Same floored percent as the member hub: steps = orientation + each published lesson.
            'percent' => intdiv(100 * (($passed ? 1 : 0) + $done), 1 + $total),
            'last_activity' => $last !== null ? Carbon::parse($last) : null,
            'certificate' => match (true) {
                $member->getAttribute('certificate_id') === null => $passed && $total > 0 && $quizzes >= $total ? 'ready' : 'none',
                $member->getAttribute('certificate_revoked_at') !== null => 'revoked',
                default => 'issued',
            },
            'practical_confirmed' => $member->getAttribute('practical_confirmed_at') !== null,
        ];
    }

    /**
     * Header numbers for the viewer's scope (and branch filter), across every matching member, not one page.
     *
     * @return array{members: int, started: int, finished: int, average: int}
     *
     * @throws AuthorizationException
     */
    public function summary(User $viewer, ?int $branchId = null): array
    {
        // One grouped query: a handful of (started, passed, done) groups, then the same rules as row() per group.
        $total = count($this->publishedKeys());
        $groups = DB::query()
            ->fromSub($this->members($viewer, $branchId)->setEagerLoads([]), 'm')
            ->selectRaw('case when orientation_id is not null or training_rows > 0 then 1 else 0 end as started')
            ->selectRaw('case when orientation_passed_at is not null then 1 else 0 end as passed')
            ->selectRaw('training_done as done, count(*) as n')
            ->groupBy('started', 'passed', 'done')
            ->get();

        $count = $percents = $started = $finished = 0;
        foreach ($groups as $g) {
            $n = (int) $g->n;
            $count += $n;
            $started += (int) $g->started * $n;
            $finished += ((int) $g->passed && $total > 0 && (int) $g->done >= $total) ? $n : 0;
            $percents += intdiv(100 * ((int) $g->passed + (int) $g->done), 1 + $total) * $n;
        }

        return [
            'members' => $count,
            'started' => $started,
            'finished' => $finished,
            'average' => $count === 0 ? 0 : (int) round($percents / $count),
        ];
    }

    /**
     * One member's per-lesson results (published lessons only) and orientation. Scores and dates only, never answers.
     *
     * @return array{orientation: array{read: int, total: int, best_score: ?int, passed: bool, completed_at: ?Carbon}, lessons: Collection<string, array{lesson: Lesson, done: bool, best_score: ?int, completed_at: ?Carbon, quiz_score: ?int, quiz_passed_at: ?Carbon}>}
     *
     * @throws AuthorizationException when the member is outside the viewer's scope
     */
    public function detail(User $viewer, User $member): array
    {
        if (! $this->members($viewer)->whereKey($member->id)->exists()) {
            throw new AuthorizationException;
        }

        $orientation = $this->lessons->orientationStatus($member);

        return [
            'orientation' => collect($orientation)->only(['read', 'total', 'best_score', 'passed', 'completed_at'])->all(),
            'lessons' => $this->lessons->progressFor($member)
                ->map(fn (array $row) => collect($row)->only(['lesson', 'done', 'best_score', 'completed_at', 'quiz_score', 'quiz_passed_at'])->all()),
        ];
    }

    /** @return list<string> the same published lessons the member hub counts */
    private function publishedKeys(): array
    {
        return $this->keys ??= $this->lessons->all()->reject(fn (Lesson $lesson) => $lesson->comingSoon)->pluck('key')->values()->all();
    }
}
