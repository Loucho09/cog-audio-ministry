<?php

namespace App\Exceptions;

use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

/** A training step that needs more of the Stage 1 orientation first. Renders as a 403. */
class OrientationRequiredException extends AccessDeniedHttpException
{
    public function __construct(string $message = 'Finish the orientation first.')
    {
        parent::__construct($message);
    }
}
