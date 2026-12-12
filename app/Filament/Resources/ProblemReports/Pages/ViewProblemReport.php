<?php

namespace App\Filament\Resources\ProblemReports\Pages;

use App\Filament\Resources\ProblemReports\ProblemReportResource;
use Filament\Resources\Pages\ViewRecord;

class ViewProblemReport extends ViewRecord
{
    protected static string $resource = ProblemReportResource::class;

    protected function getHeaderActions(): array
    {
        return [ProblemReportResource::resolveAction()];
    }
}
