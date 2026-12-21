<?php

namespace App\Http\Requests;

use App\Models\LessonProgress;
use Illuminate\Foundation\Http\FormRequest;

/** Marks an orientation section read. The section key is checked by TrainingLessons (unknown = 404); the member is the session user. */
class MarkOrientationSectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', LessonProgress::class);
    }

    public function rules(): array
    {
        return [];
    }
}
