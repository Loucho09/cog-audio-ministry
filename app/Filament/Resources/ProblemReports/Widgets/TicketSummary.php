<?php

namespace App\Filament\Resources\ProblemReports\Widgets;

use App\Models\ProblemReport;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/** Summary cards over the problem report list: how many tickets are in each status (one grouped query). */
class TicketSummary extends StatsOverviewWidget
{
    protected static bool $isLazy = false;

    protected ?string $pollingInterval = '30s';

    protected function getStats(): array
    {
        $counts = ProblemReport::query()->toBase()->selectRaw('status, count(*) as aggregate')->groupBy('status')->pluck('aggregate', 'status');
        $count = fn (string ...$statuses): int => (int) collect($statuses)->sum(fn ($s) => $counts[$s] ?? 0);

        return [
            Stat::make(ProblemReport::label(ProblemReport::OPEN), $count(ProblemReport::OPEN))->color('warning'),
            Stat::make(ProblemReport::label(ProblemReport::IN_PROGRESS), $count(ProblemReport::IN_PROGRESS))->color('info'),
            Stat::make(ProblemReport::label(ProblemReport::UNRESOLVED), $count(ProblemReport::UNRESOLVED))->color('danger'),
            Stat::make(ProblemReport::label(ProblemReport::RESOLVED), $count(ProblemReport::RESOLVED))->color('success'),
            Stat::make('Closed and archived', $count(ProblemReport::CLOSED, ProblemReport::ARCHIVED)),
        ];
    }
}
