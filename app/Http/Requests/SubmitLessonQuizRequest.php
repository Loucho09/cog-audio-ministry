<?php

namespace App\Http\Requests;

use App\Models\LessonProgress;
use App\Services\TrainingLessons;
use Illuminate\Foundation\Http\FormRequest;

/** The chosen option per lesson question. TrainingLessons scores it on the server; unknown lesson = 404 there. */
class SubmitLessonQuizRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', LessonProgress::class);
    }

    /**
     * True when the questions changed since the form was shown (or the form sent no version): the controller sends the
     * member back to the new questions without scoring. Unknown or unpublished lesson: 404.
     */
    public function questionsChanged(): bool
    {
        $current = app(TrainingLessons::class)->questionsVersion((string) $this->route('lesson')); // first: 404 before anything else
        $sent = $this->input('version');

        return ! is_string($sent) || ! hash_equals($current, $sent);
    }

    public function rules(): array
    {
        if ($this->questionsChanged()) {
            return []; // checked first, so a changed question count never shows as an answers error
        }

        // Unknown or unpublished lesson: questions() answers 404.
        $questions = count(app(TrainingLessons::class)->questions((string) $this->route('lesson')));

        // A lesson with no active questions: a loose max here; it can never pass (TrainingLessons::submitLessonQuiz).
        $answers = $questions === 0
            ? ['required', 'array', 'max:10']
            : ['required', 'array:'.implode(',', range(0, $questions - 1)), 'size:'.$questions]; // exactly keys 0..N-1

        return [
            'answers' => $answers,
            'answers.*' => ['required', 'integer', 'min:0', 'max:9'],
        ];
    }
}
