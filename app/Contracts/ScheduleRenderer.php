<?php

namespace App\Contracts;

use App\Exceptions\RosterRuleViolation;
use App\Support\Roster\ScheduleSheet;

/** Seam for turning the schedule sheet into PDF bytes (dompdf in the app, a fake in tests). */
interface ScheduleRenderer
{
    /**
     * @param  string  $look  'classic' | 'ministry' (already checked by RosterExport)
     *
     * @throws RosterRuleViolation when PDF output is not available
     */
    public function render(ScheduleSheet $sheet, string $look): string;
}
