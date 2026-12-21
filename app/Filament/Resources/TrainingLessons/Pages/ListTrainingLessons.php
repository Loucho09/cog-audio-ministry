<?php

namespace App\Filament\Resources\TrainingLessons\Pages;

use App\Filament\Resources\TrainingLessons\TrainingLessonResource;
use Database\Seeders\TrainingContentSeeder;
use Filament\Resources\Pages\ListRecords;

/** No header button: lessons come with the app (each needs a mixer guide), so there is nothing to add here. */
class ListTrainingLessons extends ListRecords
{
    protected static string $resource = TrainingLessonResource::class;

    public function mount(): void
    {
        parent::mount();

        // Idempotent: adds a row for any lesson in config/training.php that has none yet, so every lesson shows here.
        // Filament checks page access after mount, so check it here too: a forbidden visitor never writes rows.
        if (TrainingLessonResource::canAccess()) {
            app(TrainingContentSeeder::class)->run();
        }
    }
}
