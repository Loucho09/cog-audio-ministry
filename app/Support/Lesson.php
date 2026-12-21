<?php

namespace App\Support;

/** A training lesson from config/training.php; text comes from lang/en/training.php. Built by App\Services\TrainingLessons. */
final readonly class Lesson
{
    public function __construct(
        public string $key,
        public int $number,
        public string $title,
        public string $summary,
        public ?int $minutes,
        public bool $comingSoon,
    ) {}
}
