<?php

namespace App\Filament\Resources\Equipment\RelationManagers;

use App\Exceptions\Equipment\EquipmentLoanException;
use App\Filament\Resources\Equipment\EquipmentItemResource;
use App\Models\EquipmentLoan;
use App\Services\EquipmentLoanService;
use Filament\Actions\Action;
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
                TextColumn::make('borrower.name')->label('Borrower')->placeholder('Deleted account'),
                TextColumn::make('borrowed_at')->label('Borrowed')->dateTime('M j, Y g:i A')->sortable(),
                TextColumn::make('due_at')->label('Due')->dateTime('M j, Y g:i A')->placeholder('-'),
                TextColumn::make('returned_at')->label('Returned')->dateTime('M j, Y g:i A')->placeholder('Still out'),
                TextColumn::make('returnedBy.name')->label('Returned by')->placeholder('-'),
                TextColumn::make('return_condition')
                    ->label('Condition')
                    ->formatStateUsing(fn ($state) => $state?->label())
                    ->placeholder('-'),
                TextColumn::make('return_note')->label('Note')->placeholder('-')->wrap(),
            ])
            ->recordActions([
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
                EquipmentItemResource::markReturnedAction(
                    fn (EquipmentLoan $record) => $record->item,
                    fn (EquipmentLoan $record) => $record->returned_at === null,
                ),
            ]);
    }
}
