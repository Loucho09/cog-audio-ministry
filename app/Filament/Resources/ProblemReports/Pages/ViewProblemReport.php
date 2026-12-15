<?php

namespace App\Filament\Resources\ProblemReports\Pages;

use App\Filament\Resources\ProblemReports\ProblemReportResource;
use Filament\Resources\Pages\ViewRecord;

class ViewProblemReport extends ViewRecord
{
    protected static string $resource = ProblemReportResource::class;

    public function getTitle(): string
    {
        return 'Problem report '.$this->getRecord()->number();
    }

    protected function getHeaderActions(): array
    {
        return ProblemReportResource::ticketActions();
    }
}
