<?php

namespace App\Filament\Resources\Equipment\RelationManagers;

use App\Exceptions\Equipment\EquipmentLoanException;
use App\Filament\Resources\Equipment\EquipmentItemResource;
use App\Models\EquipmentLoan;
use App\Services\EquipmentLoanService;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\DateTimePicker;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Enums\FontWeight;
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
                TextColumn::make('borrower.name')->label('Borrower')->weight(FontWeight::SemiBold)->placeholder('Deleted account'),
                TextColumn::make('borrowed_at')->label('Borrowed')->date('M j, Y')->sortable()
                    ->color('gray')->wrap()->extraAttributes(['class' => 'cog-mono']),
                TextColumn::make('due_at')->label('Due')->date('M j, Y')->placeholder('No due date')
                    ->color('gray')->wrap()->extraAttributes(['class' => 'cog-mono']),
                // One status pill, like the gear list: out = orange, past its due date = dark red, back = blue with the date.
                TextColumn::make('returned_at')
                    ->label('Returned')
                    ->state(fn (EquipmentLoan $record): string => match (true) {
                        $record->returned_at !== null => 'Returned '.$record->returned_at->format('M j'),
                        $record->due_at?->isPast() ?? false => 'Overdue',
                        default => 'Still out',
                    })
                    ->badge()
                    ->color(fn (EquipmentLoan $record): string => match (true) {
                        $record->returned_at !== null => 'primary',
                        $record->due_at?->isPast() ?? false => 'danger',
                        default => 'warning',
                    }),
                TextColumn::make('returnedBy.name')->label('Returned by')->placeholder('-')->visibleFrom('xl'),
                TextColumn::make('return_condition')
                    ->label('Condition')
                    ->formatStateUsing(fn ($state) => $state?->label())
                    ->placeholder('-')
                    ->visibleFrom('md'),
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
