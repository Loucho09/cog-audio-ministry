<?php

namespace App\Filament\Resources\Equipment;

use App\Enums\EquipmentStatus;
use App\Enums\ReturnCondition;
use App\Exceptions\Equipment\EquipmentLoanException;
use App\Filament\Resources\Equipment\Pages\CreateEquipment;
use App\Filament\Resources\Equipment\Pages\EditEquipment;
use App\Filament\Resources\Equipment\Pages\ListEquipment;
use App\Filament\Resources\Equipment\RelationManagers\LoansRelationManager;
use App\Models\Branch;
use App\Models\EquipmentItem;
use App\Services\EquipmentLoanService;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;
use UnitEnum;

class EquipmentItemResource extends Resource
{
    protected static ?string $model = EquipmentItem::class;

    protected static ?string $slug = 'equipment';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSpeakerWave;

    protected static string|UnitEnum|null $navigationGroup = 'Gear & Training';

    protected static ?string $navigationLabel = 'Gear';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'gear item';

    protected static ?string $pluralModelLabel = 'gear';

    public const CATEGORIES = ['Microphone', 'Cable', 'IEM', 'Stand', 'DI', 'Other'];

    /** Rows are limited in the query so list, edit and URL access are all branch scoped. */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->visibleTo(auth()->user());
    }

    private static function isSuperAdmin(): bool
    {
        return (bool) auth()->user()?->hasRole('super-admin');
    }

    /** Non-super-admins always save into their own branch, whatever the request says. */
    public static function forceBranch(array $data): array
    {
        if (! self::isSuperAdmin()) {
            $data['branch_id'] = auth()->user()->branch_id;
        }

        return $data;
    }

    /** Items with an open loan keep their status; only the loan service changes it. */
    public static function guardStatus(EquipmentItem $record, array $data): array
    {
        if (self::isLocked($record)) {
            unset($data['status']);
        }

        // Loans copy the item's branch, so an item with any loan history cannot move branch.
        if (self::hasLoans($record)) {
            unset($data['branch_id']);
        }

        return $data;
    }

    /** @var \WeakMap<EquipmentItem, array{open: bool, any: bool}>|null */
    private static ?\WeakMap $loanFlags = null;

    /** @return array{open: bool, any: bool} one query pair per record instance */
    private static function loanFlags(EquipmentItem $record): array
    {
        self::$loanFlags ??= new \WeakMap;

        return self::$loanFlags[$record] ??= [
            'open' => $record->loans()->open()->exists(),
            'any' => $record->loans()->exists(),
        ];
    }

    private static function isLocked(?Model $record): bool
    {
        return $record instanceof EquipmentItem && $record->exists && self::loanFlags($record)['open'];
    }

    private static function hasLoans(?Model $record): bool
    {
        return $record instanceof EquipmentItem && $record->exists && self::loanFlags($record)['any'];
    }

    /** @return array<string, string> */
    private static function statusOptions(array $cases): array
    {
        return collect($cases)->mapWithKeys(fn (EquipmentStatus $s) => [$s->value => $s->label()])->all();
    }

    public static function form(Schema $schema): Schema
    {
        // Borrowed is never offered: only the loan service sets it.
        $editable = self::statusOptions([EquipmentStatus::Available, EquipmentStatus::Maintenance, EquipmentStatus::Retired]);

        return $schema
            ->columns(1)
            ->components([
                Section::make('Details')
                    ->icon(Heroicon::OutlinedSpeakerWave)
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')->label(__('terms.admin_form.gear_name'))->helperText(__('terms.admin_form.gear_name_hint'))->required()->maxLength(120),
                        TextInput::make('category')
                            ->required()
                            ->maxLength(60)
                            ->datalist(self::CATEGORIES),
                        Select::make('branch_id')
                            ->label('Branch')
                            ->options(fn () => Branch::query()->orderBy('name')->pluck('name', 'id'))
                            ->required()
                            ->searchable()
                            ->disabled(fn (?Model $record) => self::hasLoans($record))
                            ->dehydrated(fn (?Model $record) => ! self::hasLoans($record))
                            ->helperText(fn (?Model $record) => self::hasLoans($record) ? 'Cannot move an item that has loan history.' : null)
                            ->visible(fn () => self::isSuperAdmin()),
                        TextInput::make('serial_no')->label('Serial number')->helperText(__('terms.admin_form.gear_serial_hint'))->maxLength(100),
                        TextInput::make('location')->label(__('terms.admin_form.gear_location'))->helperText(__('terms.admin_form.gear_location_hint'))->maxLength(120),
                    ]),
                Section::make('Status')
                    ->icon(Heroicon::OutlinedClipboardDocumentCheck)
                    ->columns(2)
                    ->schema([
                        Select::make('status')
                            ->options($editable)
                            ->in(fn (?Model $record) => self::isLocked($record) ? array_column(EquipmentStatus::cases(), 'value') : array_keys($editable))
                            ->default(EquipmentStatus::Available->value)
                            ->required()
                            ->native(false)
                            ->disabled(fn (?Model $record) => self::isLocked($record))
                            ->dehydrated(fn (?Model $record) => ! self::isLocked($record))
                            ->helperText(fn (?Model $record) => self::isLocked($record)
                                ? 'Borrowed. Mark it returned to change the status.'
                                : null),
                        DateTimePicker::make('last_checked_at')->label('Last checked')->native(false)->maxDate(now()),
                        Textarea::make('notes')->label(__('terms.admin_form.gear_notes'))->rows(3)->maxLength(2000)->columnSpanFull(),
                    ]),
            ]);
    }

    /** Shared "Mark returned" action. $resolveItem turns the table record into the item. */
    public static function markReturnedAction(Closure $resolveItem, Closure $isVisible): Action
    {
        return Action::make('markReturned')
            ->label('Mark returned')
            ->icon(Heroicon::OutlinedArrowUturnLeft)
            ->visible($isVisible)
            ->modalHeading('Mark returned')
            ->schema([
                ToggleButtons::make('condition')
                    ->label(__('terms.gear.how_is_it'))
                    ->options(collect(ReturnCondition::cases())->mapWithKeys(fn (ReturnCondition $c) => [$c->value => $c->label()])->all())
                    ->default(ReturnCondition::Ok->value)
                    ->inline()
                    ->required()
                    ->rule(Rule::enum(ReturnCondition::class)),
                Textarea::make('note')->label('Note')->rows(3)->maxLength(500),
            ])
            ->action(function (array $data, Model $record) use ($resolveItem): void {
                try {
                    app(EquipmentLoanService::class)->return(
                        auth()->user(),
                        $resolveItem($record),
                        ReturnCondition::from($data['condition']),
                        $data['note'] ?? null,
                    );
                } catch (EquipmentLoanException $e) {
                    Notification::make()->danger()->title($e->getMessage())->send();

                    return;
                }

                Notification::make()->success()->title('Marked as returned')->send();
            });
    }

    /** @param  array<int, int|string>  $ids */
    public static function labelsUrl(array $ids): string
    {
        return route('equipment.labels', ['ids' => implode(',', $ids)]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['branch', 'openLoan.borrower']))
            ->columns([
                TextColumn::make('name')->weight(FontWeight::SemiBold)->searchable()->sortable(),
                TextColumn::make('category')->searchable()->sortable()->color('gray'),
                TextColumn::make('branch.name')
                    ->label('Branch')
                    ->sortable()
                    ->visible(fn () => self::isSuperAdmin()),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (EquipmentStatus $state) => $state->label())
                    ->color(fn (EquipmentStatus $state) => match ($state) {
                        EquipmentStatus::Available => 'success',
                        EquipmentStatus::Borrowed => 'warning',
                        EquipmentStatus::Maintenance => 'info',
                        EquipmentStatus::Retired => 'gray',
                    }),
                TextColumn::make('borrowed_by')
                    ->label('Borrowed by')
                    ->state(fn (EquipmentItem $record) => $record->openLoan?->borrower?->name)
                    ->description(fn (EquipmentItem $record) => $record->openLoan?->borrowed_at
                        ? 'since '.$record->openLoan->borrowed_at->timezone(config('app.timezone'))->format('M j, g:i A')
                        : null)
                    ->placeholder('-'),
                TextColumn::make('location')->placeholder('-')->color('gray')->searchable()->visibleFrom('md'),
                TextColumn::make('serial_no')->label('Serial number')->searchable()->placeholder('-')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('name')
            ->striped()
            ->searchPlaceholder('Search equipment')
            ->emptyStateIcon(Heroicon::OutlinedSpeakerWave)
            ->emptyStateHeading('No equipment yet')
            ->emptyStateDescription('Add the gear your audio team uses.')
            ->filters([
                SelectFilter::make('status')
                    ->options(self::statusOptions(EquipmentStatus::cases())),
                SelectFilter::make('category')
                    ->options(fn () => self::getEloquentQuery()->distinct()->orderBy('category')->pluck('category', 'category')->all()),
                SelectFilter::make('branch_id')
                    ->label('Branch')
                    ->options(fn () => Branch::query()->orderBy('name')->pluck('name', 'id'))
                    ->visible(fn () => self::isSuperAdmin()),
            ])
            ->recordActions([
                self::markReturnedAction(
                    fn (EquipmentItem $record) => $record,
                    fn (EquipmentItem $record) => $record->openLoan !== null,
                ),
                Action::make('qrLabel')
                    ->label('QR label')
                    ->icon(Heroicon::OutlinedQrCode)
                    ->url(fn (EquipmentItem $record) => self::labelsUrl([$record->getKey()]))
                    ->openUrlInNewTab(),
                EditAction::make()->iconButton()->tooltip('Edit'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('printQrLabels')
                        ->label('Print QR labels')
                        ->icon(Heroicon::OutlinedQrCode)
                        ->deselectRecordsAfterCompletion()
                        ->action(function (Collection $records, $livewire): void {
                            if ($records->count() > 200) {
                                Notification::make()->danger()->title('Select up to 200 items per label sheet.')->send();

                                return;
                            }

                            $livewire->js('window.open('.json_encode(self::labelsUrl($records->modelKeys())).', "_blank")');
                        }),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            LoansRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListEquipment::route('/'),
            'create' => CreateEquipment::route('/create'),
            'edit' => EditEquipment::route('/{record}/edit'),
        ];
    }
}
