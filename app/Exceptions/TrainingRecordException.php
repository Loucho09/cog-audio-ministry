<?php

namespace App\Exceptions;

use DomainException;

/** A training record rule failed. Messages are safe to show to users (Filament notifications). */
class TrainingRecordException extends DomainException
{
    public static function memberOtherBranch(): self
    {
        return new self('This member belongs to another branch.');
    }

    public static function memberHasNoBranch(): self
    {
        return new self('This member is not assigned to a branch yet.');
    }

    public static function notAMember(): self
    {
        return new self('Training can only be recorded for members.');
    }

    public static function actorHasNoBranch(): self
    {
        return new self('Your account is not assigned to a branch.');
    }

    public static function skillInactive(): self
    {
        return new self('This skill is no longer active.');
    }

    public static function futureDate(): self
    {
        return new self('The training date cannot be in the future.');
    }

    public static function trainerRequired(): self
    {
        return new self('Choose a trainer or type the trainer name.');
    }

    public static function trainerOtherBranch(): self
    {
        return new self('This trainer belongs to another branch.');
    }
}
