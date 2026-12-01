<?php

namespace App\Exceptions\Equipment;

use DomainException;

/** Base for equipment loan rule failures. Messages are safe to show to users. */
abstract class EquipmentLoanException extends DomainException
{
    protected const DEFAULT_MESSAGE = 'This action is not allowed.';

    public function __construct(?string $message = null)
    {
        parent::__construct($message ?? static::DEFAULT_MESSAGE);
    }
}
