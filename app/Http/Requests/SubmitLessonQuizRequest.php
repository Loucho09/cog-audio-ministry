<?php

namespace App\Http\Requests;

use App\Models\LessonProgress;
use Illuminate\Foundation\Http\FormRequest;

/** The chosen option per lesson question. TrainingLessons scores it on the server; unknown lesson = 404 there. */
class SubmitLessonQuizRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', LessonProgress::class);
    }

    public function rules(): array
    {
        $questions = count(config('training.lesson_quiz')[$this->route('lesson')] ?? []);

        // Unknown lesson: a loose max here, so the controller still answers 404 instead of a validation error.
        $answers = $questions === 0
            ? ['required', 'array', 'max:10']
            : ['required', 'array:'.implode(',', range(0, $questions - 1)), 'size:'.$questions]; // exactly keys 0..N-1

        return [
            'answers' => $answers,
            'answers.*' => ['required', 'integer', 'min:0', 'max:9'],
        ];
    }
}
