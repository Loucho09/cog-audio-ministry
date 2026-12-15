<?php

namespace App\Filament\Resources\ProblemReports\Pages;

use App\Filament\Resources\ProblemReports\ProblemReportResource;
use App\Filament\Resources\ProblemReports\Widgets\TicketSummary;
use App\Models\ProblemReport;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;

class ListProblemReports extends ListRecords
{
    protected static string $resource = ProblemReportResource::class;

    public function getTitle(): string
    {
        return 'Problem reports';
    }

    protected function getHeaderWidgets(): array
    {
        return [TicketSummary::class];
    }

    public function getDefaultActiveTab(): string|int|null
    {
        return 'open';
    }

    /** One tab per stage. Resolved and unresolved tickets stay here, never deleted; Closed holds closed and archived ones. */
    public function getTabs(): array
    {
        $counts = ProblemReport::query()->toBase()->selectRaw('status, count(*) as aggregate')->groupBy('status')->pluck('aggregate', 'status');
        $count = fn (string ...$statuses): int => (int) collect($statuses)->sum(fn ($s) => $counts[$s] ?? 0);
        $in = fn (string ...$statuses) => fn (Builder $query) => $query->whereIn('status', $statuses);

        return [
            'open' => Tab::make('Open')->icon(Heroicon::OutlinedInboxArrowDown)
                ->badge($count(ProblemReport::OPEN) ?: null)->badgeColor('warning')->modifyQueryUsing($in(ProblemReport::OPEN)),
            'in_progress' => Tab::make('In progress')->icon(Heroicon::OutlinedWrenchScrewdriver)
                ->badge($count(ProblemReport::IN_PROGRESS) ?: null)->badgeColor('info')->modifyQueryUsing($in(ProblemReport::IN_PROGRESS)),
            'resolved' => Tab::make('Resolved')->icon(Heroicon::OutlinedCheckCircle)
                ->badge($count(ProblemReport::RESOLVED) ?: null)->badgeColor('success')->modifyQueryUsing($in(ProblemReport::RESOLVED)),
            'unresolved' => Tab::make('Unresolved')->icon(Heroicon::OutlinedExclamationTriangle)
                ->badge($count(ProblemReport::UNRESOLVED) ?: null)->badgeColor('danger')->modifyQueryUsing($in(ProblemReport::UNRESOLVED)),
            'closed' => Tab::make('Closed and archived')->icon(Heroicon::OutlinedArchiveBox)
                ->badge($count(ProblemReport::CLOSED, ProblemReport::ARCHIVED) ?: null)->modifyQueryUsing($in(ProblemReport::CLOSED, ProblemReport::ARCHIVED)),
            'all' => Tab::make('All')->badge((int) $counts->sum() ?: null),
        ];
    }
}
