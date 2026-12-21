<?php

namespace App\Filament\Resources\TrainingLessons\Pages;

use App\Filament\Concerns\ReturnsToResourceList;
use App\Filament\Resources\TrainingLessons\TrainingLessonResource;
use App\Models\TrainingLesson;
use App\Services\TrainingLessons;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

/** No delete button (TrainingLessonResource::canDelete). Saving goes through TrainingLessons::updateContent. */
class EditTrainingLesson extends EditRecord
{
    use ReturnsToResourceList;

    protected static string $resource = TrainingLessonResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        /** @var TrainingLesson $lesson */
        $lesson = $this->getRecord();

        return $data + ['questions' => $lesson->questions->map(fn ($q) => [
            'question' => $q->question,
            'options' => $q->options,
            'correct' => $q->correct_index + 1,
            'active' => $q->active,
        ])->all()];
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $data['questions'] = collect($data['questions'] ?? [])->values()->map(fn (array $q) => [
            'question' => $q['question'] ?? null,
            'options' => array_values(array_map(fn ($o) => is_array($o) ? reset($o) : $o, $q['options'] ?? [])),
            'correct_index' => (int) ($q['correct'] ?? 0) - 1,
            'active' => (bool) ($q['active'] ?? true),
        ])->all();

        try {
            app(TrainingLessons::class)->updateContent($record->key, $data);
        } catch (ValidationException $e) {
            // The form rules catch almost everything first; this is the service's own check as a backstop.
            Notification::make()->danger()->title(__('training.admin.saved_failed'))->body(collect($e->errors())->flatten()->first())->send();
            $this->halt();
        }

        return $record->refresh();
    }
}
