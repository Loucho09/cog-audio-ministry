<?php

namespace App\Enums;

enum TrainingLevel: string
{
    case Learning = 'learning';
    case Assisted = 'assisted';
    case Solo = 'solo';

    /** Words live in lang/en/terms.php (Still learning / Can do with help / Can do alone). */
    public function label(): string
    {
        return __('terms.training_level.'.$this->value);
    }
}
