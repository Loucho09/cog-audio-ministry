<?php

namespace App\Services;

use App\Exceptions\OrientationRequiredException;
use App\Exceptions\QuizCooldownException;
use App\Exceptions\UnknownLessonException;
use App\Models\LessonProgress;
use App\Models\OrientationProgress;
use App\Models\TrainingLesson;
use App\Models\TrainingQuizQuestion;
use App\Models\User;
use App\Support\Lesson;
use App\Support\LessonQuizResult;
use App\Support\OrientationResult;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Virtual basic training (brain/Features/virtual-basic-training.md). Lesson text and quiz questions come from the
 * training_lessons tables (edited in Filament, v2 slice 2); a lesson with no row uses config/lang (see content()). Mixer
 * guides stay in config/training.php. Unpublished lessons are hidden from members; their saved progress stays.
 * Progress is one lesson_progress row per member and lesson key. The member always comes from the session.
 */
class TrainingLessons
{
    /** @var Collection<string, array{key: string, title: string, summary: string, minutes: int, published: bool, questions: list<array{q: string, options: list<string>, correct: int}>}>|null */
    private ?Collection $content = null;

    /**
     * The published lessons first, then the "coming soon" ones. A lesson's number is its place among ALL lessons
     * (unpublished included), so unpublishing one never renumbers the others. A finished-then-unpublished lesson drops
     * out of every total but keeps its saved progress (it counts again once published).
     *
     * @return Collection<int, Lesson>
     */
    public function all(): Collection
    {
        $number = 0;
        $ready = $this->content()
            ->map(fn (array $lesson) => [$lesson, ++$number])
            ->filter(fn (array $pair) => $pair[0]['published'])
            ->map(fn (array $pair) => $this->make($pair[0]['key'], $pair[1], $pair[0]['minutes'], false, $pair[0]['title'], $pair[0]['summary']));
        $soon = collect(config('training.coming_soon'))
            ->map(fn (string $key) => $this->make($key, ++$number, null, true));

        return $ready->values()->concat($soon)->values();
    }

    /** @throws UnknownLessonException for unknown, unpublished and "coming soon" keys */
    public function find(string $key): Lesson
    {
        return $this->ready()->firstWhere('key', $key) ?? throw new UnknownLessonException($key);
    }

    /**
     * A lesson's active quiz questions in the order they are scored. Never includes the right answers.
     *
     * @return list<array{q: string, options: list<string>}>
     *
     * @throws UnknownLessonException
     */
    public function questions(string $key): array
    {
        $this->find($key);

        return array_map(fn (array $q) => ['q' => $q['q'], 'options' => $q['options']], $this->content()[$key]['questions']);
    }

    /**
     * A fingerprint of a lesson's active questions and answer key, sent with the quiz form so a submit made while the
     * super-admin edited the quiz is turned back instead of scored. HMAC with the app key: it never reveals the answers.
     *
     * @throws UnknownLessonException
     */
    public function questionsVersion(string $key): string
    {
        $this->find($key);

        return hash_hmac('sha256', json_encode($this->content()[$key]['questions']), (string) config('app.key'));
    }

    /**
     * Saves a lesson's editable text and quiz (super-admin, Filament). Replaces the questions; members' progress rows
     * are keyed by lesson key and never touched, so a changed answer or question count affects future attempts only.
     *
     * @param  array{title: string, summary: string, minutes: int, position: int, published: bool, questions: list<array{question: string, options: list<string>, correct_index: int, active?: bool}>}  $data
     *
     * @throws UnknownLessonException when the lesson has no row
     * @throws ValidationException
     */
    public function updateContent(string $key, array $data): void
    {
        $lesson = TrainingLesson::query()->where('key', $key)->first() ?? throw new UnknownLessonException($key);
        $data = $this->trimmed($data);
        $valid = Validator::make($data, $this->contentRules($data))->validate();

        DB::transaction(function () use ($lesson, $valid) {
            $lesson->update(Arr::only($valid, ['title', 'summary', 'minutes', 'position', 'published']));
            $lesson->questions()->delete();
            foreach (array_values($valid['questions']) as $i => $question) {
                $lesson->questions()->create([
                    'position' => $i + 1,
                    'question' => $question['question'],
                    'options' => array_values($question['options']),
                    'correct_index' => (int) $question['correct_index'],
                    'active' => (bool) ($question['active'] ?? true),
                ]);
            }
        });

        $this->content = null;
    }

    /**
     * Shows or hides a lesson (the list toggle in Filament). Publishing needs at least one active question.
     *
     * @throws UnknownLessonException when the lesson has no row
     * @throws ValidationException when publishing a lesson with no active question
     */
    public function setPublished(string $key, bool $published): void
    {
        $lesson = TrainingLesson::query()->where('key', $key)->first() ?? throw new UnknownLessonException($key);
        if ($published && ! $lesson->questions()->where('active', true)->exists()) {
            throw ValidationException::withMessages(['published' => __('training.admin.needs_active_question')]);
        }

        $lesson->update(['published' => $published]);
        $this->content = null;
    }

    /**
     * One row per real lesson, keyed by lesson key.
     *
     * done = completed_at set (passing the server-scored questions; rows done before slice 1 keep theirs).
     * best_score = the self-study practice score (client-reported); quiz_score / quiz_passed = the server-scored questions.
     *
     * @return Collection<string, array{lesson: Lesson, done: bool, best_score: ?int, completed_at: ?Carbon, quiz_score: ?int, quiz_passed: bool, quiz_passed_at: ?Carbon}>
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
            'quiz_passed_at' => $rows->get($lesson->key)?->quiz_passed_at,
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
     * Scores a lesson's active questions on the server (answer key never leaves it). Keeps the best quiz score;
     * the first pass sets quiz_passed_at and completed_at (the lesson is done), which never clear. Missing or unknown
     * answers count as wrong. A lesson with no active questions never passes. Never touches best_score (the self-study
     * practice score saved by complete()).
     *
     * @param  array<int|string, mixed>  $answers  question index => chosen option index
     *
     * @throws UnknownLessonException
     * @throws OrientationRequiredException before the Stage 1 orientation is passed
     * @throws QuizCooldownException too soon after a failed attempt (see cooldown())
     */
    public function submitLessonQuiz(User $member, string $key, array $answers): LessonQuizResult
    {
        $this->find($key);
        if (! $this->practicalUnlocked($member)) {
            throw new OrientationRequiredException;
        }

        return $this->guarded($member, $key, function () use ($member, $key, $answers) {
            $answerKey = array_column($this->content()[$key]['questions'], 'correct');
            $correct = $this->countCorrect($answerKey, $answers);
            $score = (int) round(100 * $correct / max(1, count($answerKey)));
            $passed = $answerKey !== [] && $score >= $this->passMark();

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
        });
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
        $this->find($key); // an unpublished lesson is a 404 here too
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
     * @throws QuizCooldownException too soon after a failed attempt (see cooldown())
     */
    public function submitOrientationQuiz(User $member, array $answers): OrientationResult
    {
        return $this->guarded($member, 'orientation', fn () => DB::transaction(function () use ($member, $answers) {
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
        }));
    }

    /**
     * One quiz attempt at a time per member and quiz: the cooldown check, the scoring and the cooldown hit run under one
     * lock, so two submits sent together cannot both be scored (the second waits, then meets the cooldown).
     *
     * @template T of LessonQuizResult|OrientationResult
     *
     * @param  \Closure(): T  $attempt
     * @return T
     *
     * @throws QuizCooldownException
     */
    private function guarded(User $member, string $quiz, \Closure $attempt): LessonQuizResult|OrientationResult
    {
        return Cache::lock("training-quiz:{$member->id}:{$quiz}:lock", 10)->block(3, function () use ($member, $quiz, $attempt) {
            $this->cooldown($member, $quiz);
            $result = $attempt();
            $this->afterAttempt($member, $quiz, $result->passed);

            return $result;
        });
    }

    /**
     * Guessing brake, per member and quiz (not per IP): after a failed attempt wait 60 seconds; after 5 failed attempts
     * in an hour wait until that hour clears. Checked before scoring, so a blocked attempt is never scored.
     *
     * @throws QuizCooldownException
     */
    private function cooldown(User $member, string $quiz): void
    {
        $short = "training-quiz:{$member->id}:{$quiz}";
        $wait = max(
            RateLimiter::tooManyAttempts($short, 1) ? max(1, RateLimiter::availableIn($short)) : 0,
            RateLimiter::tooManyAttempts($short.':hour', 5) ? max(1, RateLimiter::availableIn($short.':hour')) : 0,
        );
        if ($wait > 0) {
            throw new QuizCooldownException($wait);
        }
    }

    /** A fail starts the cooldown; a pass clears it and may issue the certificate. */
    private function afterAttempt(User $member, string $quiz, bool $passed): void
    {
        $short = "training-quiz:{$member->id}:{$quiz}";
        if (! $passed) {
            RateLimiter::hit($short, 60);
            RateLimiter::hit($short.':hour', 3600);

            return;
        }
        RateLimiter::clear($short);
        RateLimiter::clear($short.':hour');
        // Resolved here, not injected: TrainingCertificates depends on this class.
        app(TrainingCertificates::class)->issueIfReady($member);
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
     *     progress: Collection<string, array{lesson: Lesson, done: bool, best_score: ?int, completed_at: ?Carbon, quiz_score: ?int, quiz_passed: bool, quiz_passed_at: ?Carbon, url: ?string, locked: bool}>,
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
            // 'done' needs at least one published lesson: with none open there is nothing to have finished.
            'stage' => ! $unlocked ? 'orientation' : ($progress->isNotEmpty() && $done === $progress->count() ? 'done' : 'practical'),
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

    private function make(string $key, int $number, ?int $minutes, bool $comingSoon, ?string $title = null, ?string $summary = null): Lesson
    {
        return new Lesson(
            key: $key,
            number: $number,
            title: $title ?? __("training.lessons.{$key}.title"),
            summary: $summary ?? __("training.lessons.{$key}.summary"),
            minutes: $minutes,
            comingSoon: $comingSoon,
        );
    }

    /**
     * Lesson content, read once per instance: config/lang per lesson key, overlaid by its database row when there is one
     * (the row wins, even with zero active questions). Rows sorted by position come first, code-only lessons after.
     */
    private function content(): Collection
    {
        return $this->content ??= $this->contentFromDatabase()->union($this->contentFromCode());
    }

    private function contentFromDatabase(): Collection
    {
        $rows = TrainingLesson::query()
            ->whereIn('key', array_keys(config('training.lessons'))) // a lesson needs its code guide to be taught
            ->with(['questions' => fn ($query) => $query->where('active', true)])
            ->orderBy('position')->orderBy('id')
            ->get();

        return $rows->mapWithKeys(fn (TrainingLesson $row) => [$row->key => [
            'key' => $row->key,
            'title' => $row->title,
            'summary' => $row->summary,
            'minutes' => $row->minutes,
            'published' => $row->published,
            'questions' => $row->questions->map(fn (TrainingQuizQuestion $q) => [
                'q' => $q->question, 'options' => array_values($q->options), 'correct' => $q->correct_index,
            ])->all(),
        ]]);
    }

    private function contentFromCode(): Collection
    {
        return collect(config('training.lessons'))->map(fn (array $lesson, string $key) => [
            'key' => $key,
            'title' => __("training.lessons.{$key}.title"),
            'summary' => __("training.lessons.{$key}.summary"),
            'minutes' => $lesson['minutes'],
            'published' => true,
            'questions' => collect(trans("training.guides.{$key}.quiz"))->map(fn (array $q, int $i) => [
                'q' => $q['q'], 'options' => array_values($q['options']), 'correct' => config("training.lesson_quiz.{$key}.{$i}"),
            ])->values()->all(),
        ]);
    }

    /** Trims the text fields (Livewire saves skip the TrimStrings middleware), so whitespace-only text is empty. */
    private function trimmed(array $data): array
    {
        $trim = fn (mixed $value) => is_string($value) ? trim($value) : $value;
        foreach (['title', 'summary'] as $field) {
            $data[$field] = $trim($data[$field] ?? null);
        }
        if (is_array($data['questions'] ?? null)) {
            $data['questions'] = array_map(fn (mixed $q) => is_array($q) ? array_merge($q, [
                'question' => $trim($q['question'] ?? null),
                'options' => is_array($q['options'] ?? null) ? array_map($trim, $q['options']) : ($q['options'] ?? null),
            ]) : $q, $data['questions']);
        }

        return $data;
    }

    /** True when a question list (updateContent's shape) has an active question; a missing 'active' means active. */
    public static function hasActiveQuestion(mixed $questions): bool
    {
        return collect(is_array($questions) ? $questions : [])->contains(fn (mixed $q) => is_array($q) && (bool) ($q['active'] ?? true));
    }

    /** True when the answers repeat (case and spaces ignored). */
    public static function hasDuplicateOptions(mixed $options): bool
    {
        $texts = collect(is_array($options) ? $options : [])->map(fn (mixed $o) => mb_strtolower(trim((string) (is_array($o) ? reset($o) : $o))));

        return $texts->count() !== $texts->unique()->count();
    }

    /**
     * Rules for updateContent: plain text only (no tags), 1-8 questions of 2-5 different options, a right answer that
     * exists, and a published lesson keeps at least one active question.
     */
    private function contentRules(array $data): array
    {
        $plain = 'not_regex:/<[^>]*>/';

        return [
            'title' => ['required', 'string', 'max:120', $plain],
            'summary' => ['required', 'string', 'max:300', $plain],
            'minutes' => ['required', 'integer', 'min:1', 'max:60'],
            'position' => ['required', 'integer', 'min:0', 'max:1000'],
            'published' => ['required', 'boolean'],
            'questions' => ['required', 'array', 'min:1', 'max:8', function (string $attribute, mixed $value, \Closure $fail) use ($data) {
                if (filter_var($data['published'] ?? false, FILTER_VALIDATE_BOOL) && ! self::hasActiveQuestion($value)) {
                    $fail(__('training.admin.needs_active_question'));
                }
            }],
            'questions.*.question' => ['required', 'string', 'max:300', $plain],
            'questions.*.options' => ['required', 'array', 'min:2', 'max:5', function (string $attribute, mixed $value, \Closure $fail) {
                if (self::hasDuplicateOptions($value)) {
                    $fail(__('training.admin.duplicate_options'));
                }
            }],
            'questions.*.options.*' => ['required', 'string', 'max:150', $plain],
            'questions.*.active' => ['sometimes', 'boolean'],
            'questions.*.correct_index' => ['required', 'integer', 'min:0', function (string $attribute, mixed $value, \Closure $fail) use ($data) {
                $options = data_get($data, str_replace('.correct_index', '.options', $attribute));
                if (! is_array($options) || (int) $value >= count($options)) {
                    $fail(__('training.admin.correct_out_of_range'));
                }
            }],
        ];
    }
}
