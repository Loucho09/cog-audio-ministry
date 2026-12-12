<?php

namespace App\Filament\Pages;

use App\Models\Branch;
use App\Models\User;
use App\Services\DutyReport;
use App\Services\QuietMembers;
use App\Services\RecruitingReport;
use App\Support\ReportFilter;
use App\Support\SetupChecklist;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Enums\IconPosition;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Admin page: who replied to their duties, with CSV downloads. All logic lives in DutyReport. */
class Reports extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static ?string $navigationLabel = 'Reports';

    protected static ?int $navigationSort = 6;

    protected static ?string $title = 'Reports';

    protected static ?string $slug = 'reports';

    protected string $view = 'filament.pages.reports';

    public string $period = 'this_month';

    public ?string $from = null;

    public ?string $to = null;

    public ?int $branchId = null;

    /** @var array<string, int>|null the figures of this render, kept so the header does not ask the database again */
    protected ?array $totals = null;

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->hasAdminAccess();
    }

    public function isSuperAdmin(): bool
    {
        return (bool) auth()->user()?->hasRole('super-admin');
    }

    /** @return Collection<int, string> branch names keyed by id (super-admin picker) */
    public function branchOptions(): Collection
    {
        return Branch::query()->orderBy('name')->pluck('name', 'id');
    }

    /** The chosen period, or null with a plain message when the dates are not usable. */
    public function filter(): ?ReportFilter
    {
        $branchId = $this->isSuperAdmin() ? ($this->branchId ?: null) : null;

        try {
            if ($this->period === 'custom') {
                if (! $this->from || ! $this->to) {
                    return null;
                }

                $from = $this->parseDate($this->from);
                $to = $this->parseDate($this->to);

                return $from && $to ? new ReportFilter($from, $to, $branchId) : null;
            }

            return ReportFilter::fromPreset($this->period, $branchId);
        } catch (InvalidArgumentException) {
            return null;
        }
    }

    /** Strict Y-m-d only; anything else (typed by hand or sent by a script) counts as not picked. */
    private function parseDate(string $value): ?CarbonImmutable
    {
        $date = CarbonImmutable::createFromFormat('!Y-m-d', $value);

        return $date && $date->format('Y-m-d') === $value ? $date : null;
    }

    /** The page's main button: both downloads in one menu. Each table also keeps its own button. */
    protected function getHeaderActions(): array
    {
        return [
            ActionGroup::make([
                Action::make('membersCsv')
                    ->label(__('terms.reports.download_members'))
                    ->icon(Heroicon::OutlinedUsers)
                    ->action(fn () => $this->downloadMembers()),
                Action::make('dutyTypesCsv')
                    ->label(__('terms.reports.download_types'))
                    ->icon(Heroicon::OutlinedListBullet)
                    ->action(fn () => $this->downloadDutyRoles()),
            ])
                ->label(__('terms.reports.download_menu'))
                ->icon(Heroicon::ChevronDown)
                ->iconPosition(IconPosition::After)
                ->color('primary')
                ->button(),
        ];
    }

    public function downloadMembers(): ?StreamedResponse
    {
        return $this->download('members');
    }

    public function downloadDutyRoles(): ?StreamedResponse
    {
        return $this->download('duty-roles');
    }

    private function download(string $table): ?StreamedResponse
    {
        abort_unless(static::canAccess(), 403);
        $filter = $this->filter();
        if ($filter === null) {
            Notification::make()->title('Please pick a valid period first.')->danger()->send();

            return null;
        }

        return app(DutyReport::class)->csv($this->viewer(), $filter, $table);
    }

    /** Duties in the chosen period: the big number in the page header (App\Support\PageNumber). Null when the period cannot be used. */
    public function dutyTotal(): ?int
    {
        return $this->totals['total'] ?? null;
    }

    protected function getViewData(): array
    {
        $filter = $this->filter();
        $report = app(DutyReport::class);

        return [
            'filter' => $filter,
            'totals' => $this->totals = $filter ? $report->totals($this->viewer(), $filter) : null,
            'members' => $filter ? $report->byMember($this->viewer(), $filter) : collect(),
            'dutyRoles' => $filter ? $report->byDutyRole($this->viewer(), $filter) : collect(),
            'quietMembers' => app(QuietMembers::class)->list($this->isSuperAdmin() ? ($this->branchId ?: null) : (int) $this->viewer()->branch_id),
            'recruiting' => $filter ? app(RecruitingReport::class)->for($this->viewer(), $filter) : null,
            'setupReport' => $filter ? app(SetupChecklist::class)->report($this->viewer(), $filter) : collect(),
        ];
    }

    private function viewer(): User
    {
        return auth()->user();
    }
}
