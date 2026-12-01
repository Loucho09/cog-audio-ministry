<?php

namespace App\Exceptions\Equipment;

class NotYourLoan extends EquipmentLoanException
{
    protected const DEFAULT_MESSAGE = 'Only the borrower or a branch admin can return this item.';
}
