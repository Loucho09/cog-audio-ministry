<?php

namespace App\Exceptions\Equipment;

class EquipmentOtherBranch extends EquipmentLoanException
{
    protected const DEFAULT_MESSAGE = 'This item belongs to another branch.';
}
