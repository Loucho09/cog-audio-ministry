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

    /** Tone for <x-status-pill>. Brand-only: no green or amber. */
    public function tone(): string
    {
        return match ($this) {
            self::Available => 'done',
            self::Borrowed => 'waiting',
            self::Maintenance, self::Retired => 'needs-you',
        };
    }
}
