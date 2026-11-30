<?php

namespace App\Exceptions\Equipment;

class NotAllowed extends EquipmentLoanException
{
    protected const DEFAULT_MESSAGE = 'You cannot change this loan.';
}
