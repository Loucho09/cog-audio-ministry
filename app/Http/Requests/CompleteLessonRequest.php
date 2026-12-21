<?php

namespace App\Http\Requests;

use App\Models\LessonProgress;
use Illuminate\Foundation\Http\FormRequest;

/** The score of a lesson check. The lesson key is checked by TrainingLessons (unknown = 404); the member is the session user. */
class CompleteLessonRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', LessonProgress::class);
    }

    public function rules(): array
    {
        return [
            'score' => ['required', 'integer', 'between:0,100'],
        ];
    }
}
