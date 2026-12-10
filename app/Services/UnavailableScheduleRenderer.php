<?php

namespace App\Services;

use App\Contracts\ScheduleRenderer;
use App\Exceptions\RosterRuleViolation;
use App\Support\Roster\ScheduleSheet;

/** Used until the PDF package is installed: says so in plain words instead of failing. */
final class UnavailableScheduleRenderer implements ScheduleRenderer
{
    public function render(ScheduleSheet $sheet, string $look): string
    {
        throw new RosterRuleViolation(__('roster.export.pdf_off'));
    }
}
