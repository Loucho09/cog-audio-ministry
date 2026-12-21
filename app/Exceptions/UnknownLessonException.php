<?php

namespace App\Exceptions;

use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/** A training lesson key that is not in config/training.php (or is only "coming soon"). Renders as a 404. */
class UnknownLessonException extends NotFoundHttpException
{
    public function __construct(string $key)
    {
        parent::__construct("Unknown training lesson [{$key}].");
    }
}
