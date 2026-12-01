<?php

namespace App\Enums;

enum EquipmentStatus: string
{
    case Available = 'available';
    case Borrowed = 'borrowed';
    case Maintenance = 'maintenance';
    case Retired = 'retired';

    /** Words live in lang/en/terms.php. */
    public function label(): string
    {
        return __('terms.equipment.'.$this->value);
    }
}
