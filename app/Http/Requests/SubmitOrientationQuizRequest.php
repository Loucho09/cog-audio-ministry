<?php

namespace App\Http\Requests;

use App\Models\LessonProgress;
use Illuminate\Foundation\Http\FormRequest;

/** The chosen option per orientation question. TrainingLessons scores it on the server; the member is the session user. */
class SubmitOrientationQuizRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', LessonProgress::class);
    }

    public function rules(): array
    {
        return [
            'answers' => ['required', 'array', 'max:'.count(config('training.orientation_quiz'))],
            'answers.*' => ['required', 'integer', 'between:0,9'],
        ];
    }
}
