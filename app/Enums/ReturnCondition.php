<?php

namespace App\Enums;

enum ReturnCondition: string
{
    case Ok = 'ok';
    case Damaged = 'damaged';
    case MissingParts = 'missing_parts';

    /** Words live in lang/en/terms.php (Good / Missing a part / Damaged). */
    public function label(): string
    {
        return __('terms.return_condition.'.$this->value);
    }
}
