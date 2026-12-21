<?php

namespace App\Services;

use App\Exceptions\OrientationRequiredException;
use App\Exceptions\UnknownLessonException;
use App\Models\LessonProgress;
use App\Models\OrientationProgress;
use App\Models\User;
use App\Support\Lesson;
use App\Support\LessonQuizResult;
use App\Support\OrientationResult;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Virtual basic training (brain/Features/virtual-basic-training.md). Lessons come from config/training.php;
 * progress is one lesson_progress row per member and lesson. The member always comes from the session.
 */
class TrainingLessons
{
    /** @return Collection<int, Lesson> the real lessons first, then the "coming soon" ones */
    public function all(): Collection
    {
        $number = 0;
        $ready = collect(config('training.lessons'))
            ->map(fn (array $lesson, string $key) => $this->make($key, ++$number, $lesson['minutes'], false));
        $soon = collect(config('training.coming_soon'))
            ->map(fn (string $key) => $this->make($key, ++$number, null, true));

        return $ready->values()->concat($soon)->values();
    }

    /** @throws UnknownLessonException for unknown and "coming soon" keys */
    public function find(string $key): Lesson
    {
        return $this->ready()->firstWhere('key', $key) ?? throw new UnknownLessonException($key);
    }

    /**
     * One row per real lesson, keyed by lesson key.
     *
     * done = completed_at set (passing the server-scored questions; rows done before slice 1 keep theirs).
     * best_score = the self-study practice score (client-reported); quiz_score / quiz_passed = the server-scored questions.
     *
     * @return Collection<string, array{lesson: Lesson, done: bool, best_score: ?int, completed_at: ?Carbon, quiz_score: ?int, quiz_passed: bool}>
     */
    public function progressFor(User $member): Collection
    {
        $rows = LessonProgress::query()->where('user_id', $member->id)->get()->keyBy('lesson');

        return $this->ready()->mapWithKeys(fn (Lesson $lesson) => [$lesson->key => [
            'lesson' => $lesson,
            'done' => $rows->get($lesson->key)?->completed_at !== null,
            'best_score' => $rows->get($lesson->key)?->best_score,
            'completed_at' => $rows->get($lesson->key)?->completed_at,
            'quiz_score' => $rows->get($lesson->key)?->quiz_score,
            'quiz_passed' => $rows->get($lesson->key)?->quiz_passed_at !== null,
        ]]);
    }

    /**
     * Saves the self-study practice score (client-reported). Keeps the best score. Never completes the lesson:
     * only passing the server-scored questions (submitLessonQuiz) sets completed_at.
     *
     * @throws UnknownLessonException
     * @throws OrientationRequiredException before the Stage 1 orientation is passed
     */
    public function complete(User $member, string $key, int $score): LessonProgress
    {
        $this->find($key);
        if (! $this->practicalUnlocked($member)) {
            throw new OrientationRequiredException;
        }
        $score = max(0, min(100, $score));

        return DB::transaction(function () use ($member, $key, $score) {
            $progress = $this->lockedRow(LessonProgress::class, ['user_id' => $member->id, 'lesson' => $key], ['branch_id' => $member->branch_id]);
            $progress->forceFill(['branch_id' => $member->branch_id, 'best_score' => max($progress->best_score ?? 0, $score)]);
            $progress->save();

            return $progress;
        });
    }

    /**
     * Scores a lesson's questions on the server against config training.lesson_quiz. Keeps the best quiz score;
     * the first pass sets quiz_passed_at and completed_at (the lesson is done), which never clear. Missing or unknown
     * answers count as wrong. Never touches best_score (the self-study practice score saved by complete()).
     *
     * @param  array<int|string, mixed>  $answers  question index => chosen option index
     *
     * @throws UnknownLessonException
     * @throws OrientationRequiredException before the Stage 1 orientation is passed
     */
    public function submitLessonQuiz(User $member, string $key, array $answers): LessonQuizResult
    {
        $this->find($key);
        if (! $this->practicalUnlocked($member)) {
            throw new OrientationRequiredException;
        }
        $answerKey = config('training.lesson_quiz.'.$key) ?? throw new UnknownLessonException($key);
        $correct = $this->countCorrect($answerKey, $answers);
        $score = (int) round(100 * $correct / max(1, count($answerKey)));
        $passed = $score >= $this->passMark();

        DB::transaction(function () use ($member, $key, $score, $passed) {
            $progress = $this->lockedRow(LessonProgress::class, ['user_id' => $member->id, 'lesson' => $key], ['branch_id' => $member->branch_id]);
            $progress->forceFill(['branch_id' => $member->branch_id, 'quiz_score' => max($progress->quiz_score ?? 0, $score)]);
            if ($passed) {
                $progress->quiz_passed_at ??= now();
                $progress->completed_at ??= now(); // rows done before the quiz existed keep their date
            }
            $progress->save();
        });

        return new LessonQuizResult($score, $passed, $correct, count($answerKey));
    }

    /** @return array{done: int, total: int} for the dashboard card */
    public function summary(User $member): array
    {
        $done = LessonProgress::query()
            ->where('user_id', $member->id)
            ->whereNotNull('completed_at')
            ->whereIn('lesson', $this->ready()->pluck('key'))
            ->count();

        return ['done' => $done, 'total' => $this->ready()->count()];
    }

    public function passMark(): int
    {
        return (int) config('training.pass_mark');
    }

    /** True for a lesson taught by the guided coach on the mixer (config training.guides). */
    public function hasGuide(string $key): bool
    {
        return is_array(config('training.guides.'.$key));
    }

    /** Where a lesson opens: the guide page for guided lessons, otherwise the lesson page. */
    public function lessonUrl(string $key): string
    {
        return $this->hasGuide($key) ? route('training.guide', $key) : route('training.show', $key);
    }

    /**
     * A guide definition for resources/js/training/guide/engine.js, with its lang text filled in.
     *
     * @return array{id: string, channel: int, ring: bool, setup: array<string, mixed>|object, wrong: list<array>, steps: list<array>}
     *
     * @throws UnknownLessonException for keys without a guide
     */
    public function guide(string $key): array
    {
        if (! $this->hasGuide($key)) {
            throw new UnknownLessonException($key);
        }
        $def = config('training.guides.'.$key);
        $text = fn (string $path) => __("training.guides.{$key}.{$path}");
        $rules = fn (array $rules) => array_map(fn (array $rule) => ['when' => $rule['when'], 'say' => $text('wrong.'.$rule['say'])], $rules);
        $setupPaths = array_keys(array_merge($def['setup'] ?? [], ...array_map(fn (array $step) => $step['setup'] ?? [], $def['steps'])));

        return [
            'id' => $key,
            'channel' => $def['channel'],
            // Simulated feedback in this guide: the mixer shows its RING lights (other mixers keep their strip height).
            'ring' => collect($setupPaths)->contains(fn (string $path) => str_ends_with($path, '.ring')),
            'setup' => (object) ($def['setup'] ?? []),
            'wrong' => $rules($def['wrong'] ?? []),
            'steps' => array_map(fn (array $step) => [
                'id' => $step['id'],
                'target' => $step['target'],
                'expect' => $step['expect'],
                'setup' => (object) ($step['setup'] ?? []),
                'rest' => $step['rest'] ?? false,
                'wrong' => $rules($step['wrong'] ?? []),
                'say' => $text("steps.{$step['id']}.say"),
                'why' => $text("steps.{$step['id']}.why"),
                'hint' => $text("steps.{$step['id']}.hint"),
            ], $def['steps']),
        ];
    }

    /**
     * The Stage 1 orientation sections, keyed by letter (a..f). Never includes quiz answers.
     *
     * @return Collection<string, array{key: string, letter: string, title: string, body: string}>
     */
    public function orientation(): Collection
    {
        return collect(config('training.orientation_sections'))->map(fn (string $key, string $letter) => [
            'key' => $key,
            'letter' => $letter,
            'title' => __("training.orientation.sections.{$key}.title"),
            'body' => __("training.orientation.sections.{$key}.body"),
        ]);
    }

    /** @return array{sections_read: list<string>, read: int, total: int, best_score: ?int, passed: bool, completed_at: ?Carbon} */
    public function orientationStatus(User $member): array
    {
        $row = $this->orientationRow($member);
        $read = $this->readSections($row);

        return [
            'sections_read' => $read,
            'read' => count($read),
            'total' => count(config('training.orientation_sections')),
            'best_score' => $row?->best_score,
            'passed' => $row?->completed_at !== null,
            'completed_at' => $row?->completed_at,
        ];
    }

    /**
     * Marks one section read. Safe to call again.
     *
     * @throws UnknownLessonException for a key that is not an orientation section
     */
    public function markSectionRead(User $member, string $section): void
    {
        if (! in_array($section, config('training.orientation_sections'), true)) {
            throw new UnknownLessonException($section);
        }

        DB::transaction(function () use ($member, $section) {
            $row = $this->lockedRow(OrientationProgress::class, ['user_id' => $member->id]);
            $row->forceFill(['sections_read' => array_values(array_unique([...$this->readSections($row), $section]))])->save();
        });
    }

    /**
     * Scores the quiz on the server. Keeps the best score; the first pass sets completed_at, which never clears.
     * Missing or unknown answers count as wrong.
     *
     * @param  array<int|string, mixed>  $answers  question index => chosen option index
     *
     * @throws OrientationRequiredException when not every section is read yet
     */
    public function submitOrientationQuiz(User $member, array $answers): OrientationResult
    {
        return DB::transaction(function () use ($member, $answers) {
            $row = $this->lockedRow(OrientationProgress::class, ['user_id' => $member->id]);
            if (count($this->readSections($row)) < count(config('training.orientation_sections'))) {
                throw new OrientationRequiredException('Read every orientation section before the quiz.');
            }

            $key = config('training.orientation_quiz');
            $right = $this->countCorrect($key, $answers);
            $score = (int) round(100 * $right / max(1, count($key)));
            $passed = $score >= (int) config('training.orientation_pass');

            $row->forceFill(['best_score' => max($row->best_score ?? 0, $score)]);
            if ($row->completed_at === null && $passed) {
                $row->completed_at = now();
            }
            $row->save();

            return new OrientationResult($score, $passed);
        });
    }

    public function practicalUnlocked(User $member): bool
    {
        return $this->orientationRow($member)?->completed_at !== null;
    }

    /**
     * Where a Continue button should go: the next unread section, then the quiz, then the first lesson not done.
     *
     * @return array{type: 'orientation'|'quiz'|'lesson', key: ?string}|null null when everything is done
     */
    public function continueTarget(User $member): ?array
    {
        $row = $this->orientationRow($member);

        if ($row?->completed_at === null) {
            $next = collect(config('training.orientation_sections'))->diff($this->readSections($row))->first();

            return $next !== null ? ['type' => 'orientation', 'key' => $next] : ['type' => 'quiz', 'key' => null];
        }

        $lesson = $this->progressFor($member)->firstWhere('done', false);

        return $lesson !== null ? ['type' => 'lesson', 'key' => $lesson['lesson']->key] : null;
    }

    /** The link behind every Continue button (index, orientation page, member home). */
    public function continueUrl(User $member): string
    {
        return $this->targetUrl($this->continueTarget($member));
    }

    /**
     * Everything the /training dashboard shows. Steps = the orientation (passed) + every real lesson (done).
     * Percent is floored, so 100 only when every step is done. Locked lessons are all "pending" with reason "orientation".
     *
     * @return array{
     *     stage: 'orientation'|'practical'|'done',
     *     fresh: bool,
     *     steps_done: int, steps_total: int, percent: int,
     *     unlocked: bool,
     *     orientation: array{sections_read: list<string>, read: int, total: int, best_score: ?int, passed: bool, completed_at: ?Carbon},
     *     summary: array{done: int, total: int, quiz_passed: int},
     *     progress: Collection<string, array{lesson: Lesson, done: bool, best_score: ?int, completed_at: ?Carbon, quiz_score: ?int, quiz_passed: bool, url: ?string, locked: bool}>,
     *     groups: array{completed: Collection, next: Collection, pending: Collection},
     *     achievements: list<array{key: string, title: string, description: string, earned: bool}>,
     *     achievements_earned: int,
     *     continue_target: ?array{type: string, key: ?string},
     *     continue_url: string,
     * }
     */
    public function dashboard(User $member): array
    {
        $orientation = $this->orientationStatus($member);
        $unlocked = $orientation['passed'];
        $target = $this->continueTarget($member);
        $progress = $this->progressFor($member)->map(fn (array $row) => $row + [
            'url' => $unlocked ? $this->lessonUrl($row['lesson']->key) : null, // locked lessons never leak a link
            'locked' => ! $unlocked,
        ]);
        $done = $progress->where('done', true)->count();
        $stepsDone = ($unlocked ? 1 : 0) + $done;
        $stepsTotal = 1 + $progress->count();

        $isNext = fn (array $row) => $unlocked && ! $row['done']
            && ($row['best_score'] !== null || ($target['type'] ?? null) === 'lesson' && $target['key'] === $row['lesson']->key);

        $achievements = $this->achievements($unlocked, $progress);

        return [
            'stage' => ! $unlocked ? 'orientation' : ($done < $progress->count() ? 'practical' : 'done'),
            'fresh' => $orientation['read'] === 0 && $stepsDone === 0, // nothing started yet: the friendly start state
            'steps_done' => $stepsDone,
            'steps_total' => $stepsTotal,
            'percent' => intdiv(100 * $stepsDone, $stepsTotal),
            'unlocked' => $unlocked,
            'orientation' => $orientation,
            'summary' => ['done' => $done, 'total' => $progress->count(), 'quiz_passed' => $progress->where('quiz_passed', true)->count()],
            'progress' => $progress,
            'groups' => [
                'completed' => $progress->where('done', true),
                'next' => $progress->filter($isNext),
                'pending' => $progress->reject(fn (array $row) => $row['done'] || $isNext($row)),
            ],
            'achievements' => $achievements,
            'achievements_earned' => count(array_filter(array_column($achievements, 'earned'))),
            'continue_target' => $target,
            'continue_url' => $this->targetUrl($target),
        ];
    }

    /**
     * Badges worked out from progress on every request (no table). Rules in config training.achievements.
     * "score" rules look at lesson best scores only, so passing the orientation quiz alone never earns them.
     *
     * @return list<array{key: string, title: string, description: string, earned: bool}>
     */
    private function achievements(bool $orientationPassed, Collection $progress): array
    {
        $done = $progress->where('done', true);

        return collect(config('training.achievements'))->map(fn (array $rule, string $key) => [
            'key' => $key,
            'title' => __("training.achievements.{$key}.title"),
            'description' => __("training.achievements.{$key}.description"),
            'earned' => match ($rule['type']) {
                'orientation' => $orientationPassed,
                'lesson' => (bool) ($progress[$rule['key']]['done'] ?? false),
                'lessons' => $rule['count'] === 'all' ? $progress->isNotEmpty() && $done->count() === $progress->count() : $done->count() >= $rule['count'],
                'score' => $progress->contains(fn (array $row) => ($row['best_score'] ?? -1) >= $rule['min']),
            },
        ])->values()->all();
    }

    private function targetUrl(?array $target): string
    {
        return match ($target['type'] ?? null) {
            'orientation' => route('training.orientation').'#section-'.$target['key'],
            'quiz' => route('training.orientation').'#quiz',
            'lesson' => $this->lessonUrl($target['key']),
            default => route('training.index'),
        };
    }

    /**
     * Gets or creates the unique row, then re-reads it with a lock so concurrent requests queue up. Call inside a transaction.
     *
     * @template T of Model
     *
     * @param  class-string<T>  $model
     * @return T
     */
    private function lockedRow(string $model, array $keys, array $extra = []): Model
    {
        $row = Model::unguarded(fn () => $model::query()->firstOrCreate($keys, $extra));

        return $model::query()->whereKey($row->getKey())->lockForUpdate()->firstOrFail();
    }

    /** @param  list<int>  $key  right option per question */
    private function countCorrect(array $key, array $answers): int
    {
        return collect($key)->filter(fn (int $answer, int $i) => is_scalar($answers[$i] ?? null) && (string) $answers[$i] === (string) $answer)->count();
    }

    private function orientationRow(User $member): ?OrientationProgress
    {
        return OrientationProgress::query()->where('user_id', $member->id)->first();
    }

    /** @return list<string> */
    private function readSections(?OrientationProgress $row): array
    {
        return array_values($row?->sections_read ?? []);
    }

    /** @return Collection<int, Lesson> */
    private function ready(): Collection
    {
        return $this->all()->reject(fn (Lesson $lesson) => $lesson->comingSoon)->values();
    }

    private function make(string $key, int $number, ?int $minutes, bool $comingSoon): Lesson
    {
        return new Lesson(
            key: $key,
            number: $number,
            title: __("training.lessons.{$key}.title"),
            summary: __("training.lessons.{$key}.summary"),
            minutes: $minutes,
            comingSoon: $comingSoon,
        );
    }
}
