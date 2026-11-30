<?php

namespace App\Exceptions\Equipment;

class EquipmentNotAvailable extends EquipmentLoanException
{
    protected const DEFAULT_MESSAGE = 'This item is not available right now.';
}
