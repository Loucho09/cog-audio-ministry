<?php

namespace App\Enums;

/** The answer to a weekly gear check (App\Services\EquipmentChecks). */
enum EquipmentCheckResult: string
{
    case Ok = 'ok';
    case NeedsRepair = 'needs_repair';

    /** Words live in lang/en/gear_checks.php. */
    public function label(): string
    {
        return __('gear_checks.results.'.$this->value);
    }
}
