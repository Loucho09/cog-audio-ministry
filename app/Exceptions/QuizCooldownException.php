<?php

namespace App\Exceptions;

use RuntimeException;

/** A quiz tried again too soon after a failed attempt (TrainingLessons). The attempt was not scored. */
class QuizCooldownException extends RuntimeException
{
    public function __construct(public readonly int $seconds)
    {
        parent::__construct("Try the quiz again in {$seconds} seconds.");
    }
}
