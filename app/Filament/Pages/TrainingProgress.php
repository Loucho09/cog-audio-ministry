<?php

namespace App\Filament\Pages;

use App\Filament\Support\EmptyText;
use App\Filament\Support\NameColumn;
use App\Filament\Support\StatusLook;
use App\Models\Branch;
use App\Models\LessonProgress;
use App\Models\User;
use App\Services\TrainingProgressReport;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/**
 * Admin "Training progress": read-only, one row per member or branch-admin account. All numbers come from App\Services\TrainingProgressReport,
 * which also applies the branch scope (own branch for branch-admins). Filters only pass their value to the service.
 * No edit, delete, bulk or export actions.
 */
class TrainingProgress extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static string|UnitEnum|null $navigationGroup = 'Gear & Training';

    protected static ?int $navigationSort = 6;

    protected static ?string $slug = 'training-progress';

    protected string $view = 'filament.pages.training-progress';

    public static function getNavigationLabel(): string
    {
        return __('admin_training.nav');
    }

    public function getTitle(): string
    {
        return __('admin_training.nav');
    }

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->can('viewAny', LessonProgress::class);
    }

    public function getSubheading(): ?string
    {
        return __('admin_training.lead');
    }

    public function isSuperAdmin(): bool
    {
        return (bool) auth()->user()?->hasRole('super-admin');
    }

    /** @return array{members: int, started: int, finished: int, average: int} */
    public function summary(): array
    {
        return $this->report()->summary($this->viewer(), $this->branchFilter());
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => $this->report()->members($this->viewer(), $this->branchFilter(), $this->statusFilter()))
            ->columns([
                NameColumn::make('name')->label(__('admin_training.columns.name'))
                    ->person()
                    ->details(fn (User $record) => [
                        $this->isSuperAdmin() ? ($record->branch?->name ?? __('admin_training.no_branch')) : null,
                    ])
                    ->searchable()
                    ->sortable(),
                TextColumn::make('training_orientation')->label(__('admin_training.columns.orientation'))
                    ->state(fn (User $record) => $this->orientationText($record))
                    ->color('gray')
                    ->visibleFrom('md'),
                TextColumn::make('training_done')->label(__('admin_training.columns.lessons'))
                    ->state(fn (User $record) => __('admin_training.of', ['done' => $this->row($record)['done'], 'total' => $this->row($record)['total']]))
                    ->extraAttributes(['class' => 'cog-mono']),
                TextColumn::make('training_quizzes')->label(__('admin_training.columns.quizzes'))
                    ->state(fn (User $record) => (string) $this->row($record)['quizzes'])
                    ->extraAttributes(['class' => 'cog-mono'])
                    ->visibleFrom('lg'),
                TextColumn::make('training_last_activity')->label(__('admin_training.columns.last'))
                    ->state(fn (User $record) => $this->row($record)['last_activity']?->translatedFormat('M j, Y') ?? __('admin_training.never'))
                    // users.id breaks ties (many "never" rows), so pages never repeat or skip anyone. Also the default sort.
                    ->sortable(query: fn (Builder $query, string $direction) => $query->orderBy('training_last_activity', $direction)->orderBy('users.id'))
                    ->color('gray')
                    ->extraAttributes(['class' => 'cog-mono'])
                    ->visibleFrom('lg'),
                StatusLook::pill(TextColumn::make('training_status'), fn (string $state) => match ($state) {
                    'finished' => StatusLook::Good,
                    'in_progress' => StatusLook::Waiting,
                    default => StatusLook::Off,
                })
                    ->label(__('admin_training.columns.status'))
                    ->state(fn (User $record) => $this->row($record)['status'])
                    ->formatStateUsing(fn (string $state) => __('admin_training.status.'.$state)),
            ])
            ->defaultSort('training_last_activity', 'desc')
            ->searchPlaceholder(__('admin_training.search'))
            ->filtersTriggerAction(fn (Action $action) => $action->button()->label(__('admin_training.filters.label')))
            ->filters([
                // No-op queries: the service applies both filters, so a tampered branch id only narrows the viewer's scope.
                SelectFilter::make('branch')->label(__('admin_training.filters.branch'))
                    ->options(fn () => Branch::query()->orderBy('name')->pluck('name', 'id')->all())
                    ->visible(fn () => $this->isSuperAdmin())
                    ->query(fn (Builder $query) => $query),
                SelectFilter::make('status')->label(__('admin_training.filters.status'))
                    ->options(collect(TrainingProgressReport::STATUSES)->mapWithKeys(fn (string $s) => [$s => __('admin_training.status.'.$s)])->all())
                    ->query(fn (Builder $query) => $query),
            ])
            ->recordActions([
                Action::make('details')
                    ->label(__('admin_training.view'))
                    ->icon(null)
                    ->color('primary')
                    ->button()
                    ->outlined()
                    ->modalHeading(fn (User $record) => __('admin_training.detail.heading', ['name' => $record->name]))
                    ->modalContent(fn (User $record) => view('filament.pages.training-progress-detail', [
                        'detail' => $this->report()->detail($this->viewer(), $record),
                    ]))
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel(__('admin_training.close')),
            ])
            ->emptyStateIcon(Heroicon::OutlinedAcademicCap)
            ->emptyStateHeading(EmptyText::heading(__('admin_training.empty')))
            ->emptyStateDescription(EmptyText::body(__('admin_training.empty_body')));
    }

    private function orientationText(User $record): string
    {
        $row = $this->row($record);

        return match (true) {
            $row['orientation_passed'] => __('admin_training.orientation.passed', ['score' => $row['orientation_score'] ?? 0]),
            $row['orientation_read'] > 0 => __('admin_training.orientation.reading', ['read' => $row['orientation_read'], 'total' => $row['orientation_total']]),
            default => __('admin_training.orientation.not_started'),
        };
    }

    /** @return array<string, mixed> */
    private function row(User $record): array
    {
        return $this->report()->row($record);
    }

    private function branchFilter(): ?int
    {
        $value = $this->isSuperAdmin() ? ($this->getTableFilterState('branch')['value'] ?? null) : null;

        return filled($value) ? (int) $value : null;
    }

    private function statusFilter(): ?string
    {
        $value = $this->getTableFilterState('status')['value'] ?? null;

        return in_array($value, TrainingProgressReport::STATUSES, true) ? $value : null;
    }

    /** One instance per request, so the published lesson list is read once, not once per row. */
    private ?TrainingProgressReport $report = null;

    private function report(): TrainingProgressReport
    {
        return $this->report ??= app(TrainingProgressReport::class);
    }

    private function viewer(): User
    {
        return auth()->user();
    }
}
