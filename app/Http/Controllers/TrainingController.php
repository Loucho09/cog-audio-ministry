<?php

namespace App\Http\Controllers;

use App\Exceptions\OrientationRequiredException;
use App\Exceptions\QuizCooldownException;
use App\Http\Requests\CompleteLessonRequest;
use App\Http\Requests\MarkOrientationSectionRequest;
use App\Http\Requests\SubmitLessonQuizRequest;
use App\Http\Requests\SubmitOrientationQuizRequest;
use App\Models\LessonProgress;
use App\Services\TrainingCertificates;
use App\Services\TrainingLessons;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;

/** Virtual basic training (brain/Features/virtual-basic-training.md). All logic lives in TrainingLessons. */
class TrainingController extends Controller
{
    public function __construct(private TrainingLessons $lessons, private TrainingCertificates $certificates) {}

    public function index(Request $request): View
    {
        Gate::authorize('create', LessonProgress::class);

        return view('training.index', [
            'dash' => $this->lessons->dashboard($request->user()),
            'certificate' => $this->certificates->certificateFor($request->user()),
            'comingSoon' => $this->lessons->all()->where('comingSoon', true),
        ]);
    }

    /**
     * The member's own certificate (print-friendly), or the checklist of what is still needed. Always the signed-in
     * member: no id in the route. Deliberate side effect on a GET: issues here too, for members who became ready because
     * a lesson was unpublished (no quiz pass to trigger it). Idempotent: never issues twice, never re-issues a revoked one.
     */
    public function certificate(Request $request): View
    {
        Gate::authorize('create', LessonProgress::class);
        $member = $request->user();
        $certificate = $this->certificates->certificateFor($member) ?? $this->certificates->issueIfReady($member);

        return view('training.certificate', [
            'certificate' => $certificate,
            'eligibility' => $certificate === null ? $this->certificates->eligibility($member) : null,
            'continueUrl' => $this->lessons->continueUrl($member),
        ]);
    }

    /** Stage 1: the six parts, then the quiz. Questions come from lang only; the answer key never reaches the view. */
    public function orientation(Request $request): View
    {
        Gate::authorize('create', LessonProgress::class);

        return view('training.orientation', [
            'sections' => $this->lessons->orientation(),
            'status' => $this->lessons->orientationStatus($request->user()),
            'next' => $this->lessons->continueTarget($request->user()),
            'questions' => trans('training.orientation.quiz'),
            'passMark' => (int) config('training.orientation_pass'),
        ]);
    }

    public function show(Request $request, string $lesson): View|RedirectResponse
    {
        Gate::authorize('create', LessonProgress::class);
        $found = $this->lessons->find($lesson);
        $this->requireOrientation($request);

        if ($this->lessons->hasGuide($found->key)) {
            return redirect()->route('training.guide', $found->key);
        }

        return view('training.show', [
            'lesson' => $found,
            'progress' => $this->lessons->progressFor($request->user())[$found->key],
            'passMark' => $this->lessons->passMark(),
        ]);
    }

    /** Free-practice mixer (resources/js/training/mixer). Same gate as the lessons; nothing is saved. */
    public function simulator(Request $request): View
    {
        Gate::authorize('create', LessonProgress::class);
        $this->requireOrientation($request);

        return view('training.simulator', [
            'channels' => $this->channels(),
            // Set by the share fallback (SharedSongController): the song was lost, so the page asks to share it again.
            'shareAgain' => $request->query('shared') === 'again',
        ]);
    }

    /** A guided lesson on the mixer (resources/js/training/guide). Saved like any lesson, through complete(). */
    public function guide(Request $request, string $guide): View
    {
        Gate::authorize('create', LessonProgress::class);
        $definition = $this->lessons->guide($guide); // unknown guide stays a 404, even before orientation
        $this->requireOrientation($request);

        return view('training.guide', [
            'guide' => $definition,
            'lesson' => $this->lessons->find($guide),
            'progress' => $this->lessons->progressFor($request->user())[$guide],
            'questions' => $this->lessons->questions($guide), // no answer key
            'questionsVersion' => $this->lessons->questionsVersion($guide),
            'passMark' => $this->lessons->passMark(),
            'channels' => $this->channels(),
        ]);
    }

    public function complete(CompleteLessonRequest $request, string $lesson): RedirectResponse
    {
        $this->lessons->find($lesson); // unknown lesson stays a 404, even before orientation
        $this->requireOrientation($request);

        $score = $request->integer('score');
        $this->lessons->complete($request->user(), $lesson, $score);

        $message = $score >= $this->lessons->passMark()
            ? __('training.saved_pass', ['score' => $score])
            : __('training.saved_try', ['score' => $score]);

        return redirect()->to($this->lessons->lessonUrl($lesson))->with('status', $message);
    }

    /** The lesson questions, scored on the server. The result never says which answers were right. */
    public function lessonQuiz(SubmitLessonQuizRequest $request, string $lesson): RedirectResponse
    {
        $this->requireOrientation($request); // 403 before anything else, even for an out-of-date form
        if ($request->questionsChanged()) {
            return redirect()->to($this->lessons->lessonUrl($lesson))->with('status', __('training.guide.quiz_changed'));
        }

        $back = redirect()->to($this->lessons->lessonUrl($lesson));
        try {
            $result = $this->lessons->submitLessonQuiz($request->user(), $lesson, $request->validated('answers'));
        } catch (QuizCooldownException $wait) {
            return $back->with('status', $this->waitMessage($wait));
        }

        // A fail never says how many were right (that would help guessing); the score shows on a pass only.
        return $back->with('status', $result->passed
            ? __('training.guide.quiz_pass', ['right' => $result->correct, 'total' => $result->total, 'score' => $result->score])
            : __('training.guide.quiz_try', ['mark' => $this->lessons->passMark()]));
    }

    public function readSection(MarkOrientationSectionRequest $request, string $section): RedirectResponse
    {
        $this->lessons->markSectionRead($request->user(), $section);
        $next = $this->lessons->continueTarget($request->user());

        // Lands on the next unread part, or the quiz once all are read.
        return redirect()->route('training.orientation')
            ->withFragment(($next['type'] ?? null) === 'orientation' ? 'section-'.$next['key'] : 'quiz');
    }

    public function submitQuiz(SubmitOrientationQuizRequest $request): RedirectResponse
    {
        $back = redirect()->route('training.orientation')->withFragment('quiz');
        try {
            $result = $this->lessons->submitOrientationQuiz($request->user(), $request->validated('answers'));
        } catch (QuizCooldownException $wait) {
            return $back->with('status', $this->waitMessage($wait));
        }

        $message = $result->passed
            ? __('training.orientation.saved_pass', ['score' => $result->score])
            : __('training.orientation.saved_try', ['mark' => (int) config('training.orientation_pass')]);

        return $back
            ->with('status', $message)
            ->with('orientation_result', ['score' => $result->score, 'passed' => $result->passed]);
    }

    private function waitMessage(QuizCooldownException $wait): string
    {
        return $wait->seconds > 90
            ? __('training.quiz_wait_minutes', ['minutes' => (int) ceil($wait->seconds / 60)])
            : __('training.quiz_wait', ['seconds' => $wait->seconds]);
    }

    /** Mixer channel strips for the simulator partial (training/simulator/mixer.blade.php). */
    private function channels(): Collection
    {
        return collect(config('training.simulator_channels'))
            ->map(fn (array $channel, string $key) => $channel + ['name' => __('training.simulator.channels.'.$key)])
            ->values();
    }

    /** The practice lessons open only after the Stage 1 orientation is passed. */
    private function requireOrientation(Request $request): void
    {
        if (! $this->lessons->practicalUnlocked($request->user())) {
            throw new OrientationRequiredException;
        }
    }
}
