<?php

namespace Database\Seeders;

use App\Models\TrainingLesson;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Copies the lesson text and quiz questions from config/training.php + lang/en/training.php into the database.
 * Idempotent: a lesson that already has a row is left alone, so admin edits survive every re-run.
 * Run when the Filament lesson list opens (ListTrainingLessons::mount) and safe by hand:
 * php artisan db:seed --class=TrainingContentSeeder --force. Optional: lessons without a row use config/lang.
 */
class TrainingContentSeeder extends Seeder
{
    /** @throws RuntimeException when config training.lesson_quiz and the lang questions are out of step */
    public function run(): void
    {
        $position = 0;
        foreach (config('training.lessons') as $key => $lesson) {
            $position++;
            if (TrainingLesson::query()->where('key', $key)->exists()) {
                continue;
            }

            $answers = config("training.lesson_quiz.{$key}", []);
            $questions = trans("training.guides.{$key}.quiz");
            $questions = is_array($questions) ? array_values($questions) : [];
            // Checked before anything is saved, so a drift never leaves a half-seeded lesson that later runs skip.
            foreach ($questions as $i => $question) {
                if (! array_key_exists($i, $answers)) {
                    throw new RuntimeException("Training content drift: lesson '{$key}' question ".($i + 1).' has no right answer in config training.lesson_quiz.');
                }
            }

            DB::transaction(function () use ($key, $lesson, $position, $answers, $questions) {
                $row = (new TrainingLesson)->forceFill([
                    'key' => $key, // never mass assignable
                    'title' => __("training.lessons.{$key}.title"),
                    'summary' => __("training.lessons.{$key}.summary"),
                    'minutes' => $lesson['minutes'],
                    'position' => $position,
                    'published' => true,
                ]);
                $row->save();

                foreach ($questions as $i => $question) {
                    $row->questions()->create([
                        'position' => $i + 1,
                        'question' => $question['q'],
                        'options' => array_values($question['options']),
                        'correct_index' => $answers[$i],
                        'active' => true,
                    ]);
                }
            });
        }
    }
}
