<?php

namespace App\Filament\Resources\Supplies;

use App\Filament\Resources\Supplies\Pages\CreateSupply;
use App\Filament\Resources\Supplies\Pages\EditSupply;
use App\Filament\Resources\Supplies\Pages\ListSupplies;
use App\Filament\Support\EmptyText;
use App\Filament\Support\NameColumn;
use App\Filament\Support\StatusLook;
use App\Models\Branch;
use App\Models\Supply;
use App\Support\SupplyStock;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rules\Unique;
use UnitEnum;

class SupplyResource extends Resource
{
    protected static ?string $model = Supply::class;

    protected static ?string $slug = 'supplies';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArchiveBox;

    protected static string|UnitEnum|null $navigationGroup = 'Gear & Training';

    protected static ?int $navigationSort = 4;

    protected static bool $hasTitleCaseModelLabel = false;

    public static function getNavigationLabel(): string
    {
        return __('supplies.nav');
    }

    public static function getModelLabel(): string
    {
        return __('supplies.model');
    }

    public static function getPluralModelLabel(): string
    {
        return __('supplies.plural');
    }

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

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make(__('supplies.nav'))
                    ->icon(Heroicon::OutlinedArchiveBox)
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label(__('supplies.name'))
                            ->helperText(__('supplies.name_hint'))
                            ->required()
                            ->maxLength(80)
                            ->unique(ignoreRecord: true, modifyRuleUsing: fn (Unique $rule, $get) => $rule->where('branch_id', self::isSuperAdmin() ? $get('branch_id') : auth()->user()?->branch_id)),
                        Select::make('branch_id')
                            ->label('Branch')
                            ->options(fn () => Branch::query()->orderBy('name')->pluck('name', 'id'))
                            ->required()
                            ->searchable()
                            ->live()
                            ->visible(fn () => self::isSuperAdmin()),
                        TextInput::make('unit')->label(__('supplies.unit'))->helperText(__('supplies.unit_hint'))->maxLength(20),
                        TextInput::make('quantity')->label(__('supplies.quantity'))->integer()->minValue(0)->maxValue(100000)->default(0)->required(),
                        TextInput::make('low_at')->label(__('supplies.low_at'))->helperText(__('supplies.low_at_hint'))->integer()->minValue(0)->maxValue(100000)->default(0)->required(),
                        Textarea::make('notes')->label(__('supplies.notes'))->helperText(__('supplies.notes_hint'))->rows(2)->maxLength(500)->columnSpanFull(),
                    ]),
            ]);
    }

    /** "Used some" (take away) or "Restocked" (add): asks how many, then updates the count and the alert. */
    private static function countAction(string $name, int $sign): Action
    {
        return Action::make($name)
            ->label(__('supplies.'.($sign < 0 ? 'used' : 'restocked')))
            ->icon($sign < 0 ? Heroicon::OutlinedMinusCircle : Heroicon::OutlinedPlusCircle)
            ->authorize(fn (Supply $record): bool => (bool) auth()->user()?->can('update', $record))
            ->modalWidth('sm')
            ->schema([
                TextInput::make('amount')->label(__('supplies.how_many'))->integer()->minValue(1)->maxValue(100000)->default(1)->required(),
            ])
            ->action(function (array $data, Supply $record) use ($sign): void {
                $supply = SupplyStock::adjust($record, $sign * (int) $data['amount']);

                Notification::make()->success()->title(__($sign < 0 ? 'supplies.saved_used' : 'supplies.saved_restocked', [
                    'name' => $supply->name,
                    'count' => trim($supply->quantity.' '.($supply->unit ?? '')),
                ]))->send();
            });
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('branch'))
            ->columns([
                NameColumn::make('name')
                    ->ringIcon(Heroicon::OutlinedArchiveBox)
                    ->details(fn (Supply $record) => [
                        ['lg', self::isSuperAdmin() ? $record->branch?->name : null],
                        ['lg', $record->notes],
                    ])
                    ->searchable()
                    ->sortable(),
                TextColumn::make('quantity')
                    ->label(__('supplies.quantity'))
                    ->formatStateUsing(fn (Supply $record) => trim($record->quantity.' '.($record->unit ?? '')))
                    ->sortable(),
                StatusLook::pill(TextColumn::make('low_at')->label(__('supplies.low_at')), fn ($state, Supply $record) => match (true) {
                    $record->isLow() => StatusLook::NeedsYou,
                    $record->low_at > 0 => StatusLook::Good,
                    default => StatusLook::Off,
                })
                    ->formatStateUsing(fn ($state, Supply $record) => match (true) {
                        $record->isLow() => __('supplies.pill_low'),
                        $record->low_at > 0 => __('supplies.pill_ok'),
                        default => __('supplies.pill_none'),
                    }),
                TextColumn::make('branch.name')
                    ->label('Branch')
                    ->sortable()
                    ->visible(fn () => self::isSuperAdmin())
                    ->visibleFrom('lg'),
            ])
            ->defaultSort('name')
            ->searchPlaceholder(__('supplies.search'))
            ->emptyStateIcon(Heroicon::OutlinedArchiveBox)
            ->emptyStateHeading(EmptyText::heading(__('supplies.empty_heading')))
            ->emptyStateDescription(EmptyText::body(__('supplies.empty_body')))
            ->emptyStateActions([
                CreateAction::make()->label(__('supplies.new'))->icon(null)->button(),
            ])
            ->filtersTriggerAction(fn (Action $action) => $action->button()->label('Filters'))
            ->filters([
                Filter::make('low')
                    ->label(__('supplies.filter_low'))
                    ->query(fn (Builder $query) => $query->where('low_at', '>', 0)->whereColumn('quantity', '<=', 'low_at')),
                SelectFilter::make('branch_id')
                    ->label('Branch')
                    ->options(fn () => Branch::query()->orderBy('name')->pluck('name', 'id'))
                    ->visible(fn () => self::isSuperAdmin()),
            ])
            ->recordActions([
                self::countAction('used', -1)->icon(null)->color('primary')->button()->outlined(),
                ActionGroup::make([
                    self::countAction('restocked', 1),
                    EditAction::make()->label('Edit')->icon(Heroicon::OutlinedPencilSquare),
                    DeleteAction::make(),
                ])->tooltip('More actions'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSupplies::route('/'),
            'create' => CreateSupply::route('/create'),
            'edit' => EditSupply::route('/{record}/edit'),
        ];
    }
}
