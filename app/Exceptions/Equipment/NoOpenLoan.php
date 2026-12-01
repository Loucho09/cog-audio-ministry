<?php

namespace App\Exceptions\Equipment;

class NoOpenLoan extends EquipmentLoanException
{
    protected const DEFAULT_MESSAGE = 'This item is not borrowed.';
}
