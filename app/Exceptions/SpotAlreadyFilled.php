<?php

namespace App\Exceptions;

/** Thrown when someone else filled the last open place of a duty first. The message stays the same for Filament. */
class SpotAlreadyFilled extends RosterRuleViolation
{
    public function __construct(string $message = 'That duty is already full for this event.')
    {
        parent::__construct($message);
    }
}
