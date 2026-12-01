<?php

namespace App\Enums;

enum TrainingLevel: string
{
    case Learning = 'learning';
    case Assisted = 'assisted';
    case Solo = 'solo';

    public function label(): string
    {
        return match ($this) {
            self::Learning => 'Learning',
            self::Assisted => 'Assisted',
            self::Solo => 'Solo',
        };
    }
}
