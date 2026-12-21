<?php

namespace App\Http\Controllers;

use App\Exceptions\OrientationRequiredException;
use App\Http\Requests\CompleteLessonRequest;
use App\Http\Requests\MarkOrientationSectionRequest;
use App\Http\Requests\SubmitLessonQuizRequest;
use App\Http\Requests\SubmitOrientationQuizRequest;
use App\Models\LessonProgress;
use App\Services\TrainingLessons;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;

/** Virtual basic training (brain/Features/virtual-basic-training.md). All logic lives in TrainingLessons. */
class TrainingController extends Controller
{
    public function __construct(private TrainingLessons $lessons) {}

    public function index(Request $request): View
    {
        Gate::authorize('create', LessonProgress::class);

        return view('training.index', [
            'dash' => $this->lessons->dashboard($request->user()),
            'comingSoon' => $this->lessons->all()->where('comingSoon', true),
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

        return view('training.simulator', ['channels' => $this->channels()]);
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

        $result = $this->lessons->submitLessonQuiz($request->user(), $lesson, $request->validated('answers'));
        $words = ['right' => $result->correct, 'total' => $result->total, 'score' => $result->score];

        return redirect()->to($this->lessons->lessonUrl($lesson))
            ->with('status', __($result->passed ? 'training.guide.quiz_pass' : 'training.guide.quiz_try', $words));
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
        $result = $this->lessons->submitOrientationQuiz($request->user(), $request->validated('answers'));

        $message = $result->passed
            ? __('training.orientation.saved_pass', ['score' => $result->score])
            : __('training.orientation.saved_try', ['score' => $result->score]);

        return redirect()->route('training.orientation')->withFragment('quiz')
            ->with('status', $message)
            ->with('orientation_result', ['score' => $result->score, 'passed' => $result->passed]);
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
