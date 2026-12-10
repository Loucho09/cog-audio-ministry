<?php

namespace App\Filament\Resources\Equipment\RelationManagers;

use App\Exceptions\Equipment\EquipmentLoanException;
use App\Filament\Resources\Equipment\EquipmentItemResource;
use App\Filament\Support\NameColumn;
use App\Filament\Support\StatusLook;
use App\Models\EquipmentLoan;
use App\Services\EquipmentLoanService;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\DateTimePicker;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/** Read-only loan history. Loans change only through EquipmentLoanService. */
class LoansRelationManager extends RelationManager
{
    protected static string $relationship = 'loans';

    protected static ?string $title = 'Loan history';

    /** Also requires the item policy, so another branch item never opens this manager. */
    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return parent::canViewForRecord($ownerRecord, $pageClass)
            && (auth()->user()?->can('view', $ownerRecord) ?? false);
    }

    public function isReadOnly(): bool
    {
        return false;
    }

    protected function canCreate(): bool
    {
        return false;
    }

    protected function canEdit(Model $record): bool
    {
        return false;
    }

    protected function canDelete(Model $record): bool
    {
        return false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['borrower', 'returnedBy']))
            ->defaultSort('borrowed_at', 'desc')
            ->columns([
                NameColumn::make('borrower.name')->label('Borrower')->person()->placeholder('Deleted account')
                    ->details(fn (EquipmentLoan $record) => [
                        ['md', $record->borrowed_at ? __('terms.gear.since', ['date' => $record->borrowed_at->format('M j, Y')]) : null],
                        ['lg', $record->due_at ? __('terms.gear.due', ['date' => $record->due_at->format('M j, Y')]) : 'No due date'],
                        ['xl', $record->return_condition?->label()],
                        ['xl', $record->returnedBy ? __('terms.lists.returned_by', ['name' => $record->returnedBy->name]) : null],
                        ['xl', $record->return_note],
                    ]),
                TextColumn::make('borrowed_at')->label('Borrowed')->date('M j, Y')->sortable()
                    ->color('gray')->extraAttributes(['class' => 'cog-mono'])->visibleFrom('md'),
                TextColumn::make('due_at')->label('Due')->date('M j, Y')->placeholder('No due date')
                    ->color('gray')->extraAttributes(['class' => 'cog-mono'])->visibleFrom('lg'),
                // One status pill, like the gear list.
                StatusLook::pill(TextColumn::make('returned_at'), fn ($state, EquipmentLoan $record) => match (true) {
                    $record->returned_at !== null => StatusLook::Good,
                    $record->due_at?->isPast() ?? false => StatusLook::Late,
                    default => StatusLook::Waiting,
                })
                    ->label('Returned')
                    ->state(fn (EquipmentLoan $record): string => match (true) {
                        $record->returned_at !== null => 'Returned '.$record->returned_at->format('M j'),
                        $record->due_at?->isPast() ?? false => 'Overdue',
                        default => 'Still out',
                    }),
                TextColumn::make('returnedBy.name')->label('Returned by')->placeholder('-')->visibleFrom('xl'),
                TextColumn::make('return_condition')
                    ->label('Condition')
                    ->formatStateUsing(fn ($state) => $state?->label())
                    ->placeholder('-')
                    ->visibleFrom('xl'),
                TextColumn::make('return_note')->label('Note')->placeholder('-')->wrap()->visibleFrom('xl'),
            ])
            ->emptyStateHeading('Never borrowed yet')
            ->emptyStateDescription('Each time someone borrows this gear, it shows here.')
            ->recordActions([
                // Like the gear list: one outline button ("Mark returned" while out), the rest in the ⋮ menu.
                EquipmentItemResource::markReturnedAction(
                    fn (EquipmentLoan $record) => $record->item,
                    fn (EquipmentLoan $record) => $record->returned_at === null,
                )->icon(null)->color('primary')->button()->outlined(),
                ActionGroup::make([
                    Action::make('setDueDate')
                        ->label('Set due date')
                        ->icon(Heroicon::OutlinedCalendarDays)
                        ->visible(fn (EquipmentLoan $record) => $record->returned_at === null)
                        ->fillForm(fn (EquipmentLoan $record) => ['due_at' => $record->due_at])
                        ->schema([
                            DateTimePicker::make('due_at')
                                ->label('Due')
                                ->native(false)
                                ->after('now')
                                ->helperText('Leave empty for no due date.'),
                        ])
                        ->action(function (array $data, EquipmentLoan $record): void {
                            try {
                                app(EquipmentLoanService::class)->setDueAt(
                                    auth()->user(),
                                    $record,
                                    filled($data['due_at'] ?? null) ? Carbon::parse($data['due_at']) : null,
                                );
                            } catch (EquipmentLoanException $e) {
                                Notification::make()->danger()->title($e->getMessage())->send();

                                return;
                            }

                            Notification::make()->success()->title('Due date saved')->send();
                        }),
                ])->tooltip('More actions'),
            ]);
    }
}
