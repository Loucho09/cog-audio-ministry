<?php

namespace App\Support;

/** One lesson quiz attempt, scored on the server (TrainingLessons::submitLessonQuiz). Never says which answers were right. */
final readonly class LessonQuizResult
{
    public function __construct(
        public int $score,
        public bool $passed,
        public int $correct,
        public int $total,
    ) {}
}
