<?php

namespace App\Support;

/** The result of one orientation quiz attempt (TrainingLessons::submitOrientationQuiz). */
final readonly class OrientationResult
{
    public function __construct(
        public int $score,
        public bool $passed,
    ) {}
}
