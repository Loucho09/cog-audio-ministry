<?php

namespace App\Services;

use App\Contracts\ScheduleRenderer;
use App\Support\Roster\ScheduleSheet;
use Barryvdh\DomPDF\Facade\Pdf;

/** PDF adapter over barryvdh/laravel-dompdf. Bound only when that package is installed (see AppServiceProvider). */
final class DompdfScheduleRenderer implements ScheduleRenderer
{
    public function render(ScheduleSheet $sheet, string $look): string
    {
        return Pdf::loadView('roster.export.sheet', ['sheet' => $sheet, 'look' => $look])
            ->setPaper('a4', 'landscape')
            ->output();
    }
}
