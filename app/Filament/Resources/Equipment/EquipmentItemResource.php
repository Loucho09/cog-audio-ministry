<?php

namespace App\Filament\Resources\Equipment;

use App\Enums\EquipmentCheckResult;
use App\Enums\EquipmentStatus;
use App\Enums\ReturnCondition;
use App\Exceptions\Equipment\EquipmentLoanException;
use App\Filament\Resources\Equipment\Pages\CreateEquipment;
use App\Filament\Resources\Equipment\Pages\EditEquipment;
use App\Filament\Resources\Equipment\Pages\ListEquipment;
use App\Filament\Resources\Equipment\RelationManagers\ChecksRelationManager;
use App\Filament\Resources\Equipment\RelationManagers\LoansRelationManager;
use App\Filament\Support\EmptyText;
use App\Filament\Support\NameColumn;
use App\Filament\Support\StatusLook;
use App\Models\Branch;
use App\Models\EquipmentItem;
use App\Services\EquipmentChecks;
use App\Services\EquipmentLoanService;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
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
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\HtmlString;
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

    /** Sentence case in titles and buttons ("Edit gear item", not "Edit Gear Item"), like the rest of the admin. */
    protected static bool $hasTitleCaseModelLabel = false;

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
                            // While out, show "Borrowed" (the friendly label), not the raw value. Still never offered as a choice.
                            ->options(fn (?Model $record) => self::isLocked($record) ? self::statusOptions(EquipmentStatus::cases()) : $editable)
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

    /** Shared "Mark brought back" action. $resolveItem turns the table record into the item. */
    public static function markReturnedAction(Closure $resolveItem, Closure $isVisible): Action
    {
        return Action::make('markReturned')
            ->label('Mark brought back')
            ->icon(Heroicon::OutlinedArrowUturnLeft)
            ->extraAttributes(['class' => 'cog-row-btn-wide'])
            ->visible($isVisible)
            // Same rule EquipmentLoanService::return enforces: the borrower, or an admin of the item's branch.
            // Hidden (not a failing toast) when not allowed; the service still checks on submit.
            ->authorize(fn (Model $record): bool => self::canMarkReturned($resolveItem($record)))
            ->modalHeading('Mark brought back')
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

    /** Borrower of the open loan, or anyone allowed to manage the item (branch-admin of its branch; super-admin via Gate::before). */
    private static function canMarkReturned(?EquipmentItem $item): bool
    {
        $user = auth()->user();

        if ($item === null || $user === null) {
            return false;
        }

        return (int) $item->openLoan?->user_id === (int) $user->id || $user->can('update', $item);
    }

    /** OK / Needs repair + an optional note, for the row and bulk "Mark checked" actions. */
    private static function checkFields(): array
    {
        return [
            ToggleButtons::make('result')
                ->label(__('gear_checks.how_is_it'))
                ->options(collect(EquipmentCheckResult::cases())->mapWithKeys(fn (EquipmentCheckResult $r) => [$r->value => $r->label()])->all())
                ->default(EquipmentCheckResult::Ok->value)
                ->helperText(__('gear_checks.repair_hint'))
                ->inline()
                ->required()
                ->rule(Rule::enum(EquipmentCheckResult::class)),
            Textarea::make('note')->label(__('gear_checks.note'))->placeholder(__('gear_checks.note_hint'))->rows(3)->maxLength(500),
        ];
    }

    private static function markChecked(EquipmentItem $item, array $data): void
    {
        app(EquipmentChecks::class)->markChecked(auth()->user(), $item, EquipmentCheckResult::from($data['result']), $data['note'] ?? null);
    }

    /** "Dec 27", "Overdue · Dec 13", "Never checked", "Checks after return" or "Not needed". */
    private static function nextCheckLabel(EquipmentItem $record): string
    {
        $next = app(EquipmentChecks::class)->nextCheckAt($record);

        return match (true) {
            $next === null => $record->status === EquipmentStatus::Borrowed ? __('gear_checks.after_return') : __('gear_checks.not_needed'),
            $record->last_checked_at === null => __('gear_checks.never'),
            $next->isPast() || $next->equalTo(now()) => __('gear_checks.overdue', ['date' => $next->timezone(config('app.timezone'))->format('M j')]),
            default => $next->timezone(config('app.timezone'))->format('M j'),
        };
    }

    /** An open loan whose due date has passed. Uses the eager-loaded openLoan (no extra query). */
    private static function isOverdue(EquipmentItem $record): bool
    {
        return $record->openLoan?->due_at !== null && $record->openLoan->due_at->isPast();
    }

    /** "Since Dec 1 · due Dec 5" for an item that is out; null when it is on the shelf. */
    private static function loanLine(EquipmentItem $record): ?string
    {
        $loan = $record->openLoan;
        if ($loan?->borrowed_at === null) {
            return null;
        }

        $tz = config('app.timezone');
        $line = __('terms.gear.since', ['date' => $loan->borrowed_at->timezone($tz)->format('M j')]);

        return $loan->due_at ? $line.' · '.__('terms.gear.due', ['date' => $loan->due_at->timezone($tz)->format('M j')]) : $line;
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
                NameColumn::make('name')
                    ->ringIcon(Heroicon::OutlinedMicrophone)
                    ->details(fn (EquipmentItem $record) => [
                        $record->category,
                        filled($record->serial_no) ? 'SN '.$record->serial_no : null,
                        ['lg', self::isSuperAdmin() ? $record->branch?->name : null],
                        ['lg', $record->location],
                        ['lg', $record->openLoan?->borrower?->name],
                        ['lg', self::loanLine($record)],
                    ])
                    ->searchable(['name', 'category', 'serial_no'])
                    ->sortable(),
                TextColumn::make('branch.name')
                    ->label('Branch')
                    ->sortable()
                    ->visible(fn () => self::isSuperAdmin())
                    ->visibleFrom('lg'),
                StatusLook::pill(TextColumn::make('status'), fn (EquipmentStatus $state, EquipmentItem $record) => self::isOverdue($record) ? StatusLook::Late : match ($state) {
                    EquipmentStatus::Available => StatusLook::Good,
                    EquipmentStatus::Borrowed => StatusLook::Waiting,
                    EquipmentStatus::Maintenance => StatusLook::Problem,
                    EquipmentStatus::Retired => StatusLook::Off,
                })
                    ->formatStateUsing(fn (EquipmentStatus $state, EquipmentItem $record) => self::isOverdue($record)
                        ? __('terms.gear.overdue')
                        : $state->label()),
                // Borrower + mono readout "Since Dec 1 · due Dec 5" under it (one column so PC rows fit; smaller screens show it under the name).
                TextColumn::make('borrowed_by')
                    ->label('Borrowed by')
                    ->state(fn (EquipmentItem $record) => $record->openLoan?->borrower?->name)
                    // Empty cell (not on loan): no row link to click.
                    ->disabledClick(fn (EquipmentItem $record) => ! $record->openLoan?->borrower)
                    ->wrap()
                    ->description(fn (EquipmentItem $record) => ($line = self::loanLine($record))
                        ? new HtmlString('<span class="cog-mono">'.e($line).'</span>')
                        : null)
                    ->visibleFrom('lg'),
                TextColumn::make('location')->placeholder('-')->color('gray')->searchable()->visibleFrom('lg'),
                StatusLook::pill(TextColumn::make('next_check'), fn ($state, EquipmentItem $record) => match (true) {
                    app(EquipmentChecks::class)->isDue($record) => StatusLook::Late,
                    $record->status === EquipmentStatus::Borrowed => StatusLook::Waiting,
                    $record->status === EquipmentStatus::Retired => StatusLook::Off,
                    default => StatusLook::Good,
                })
                    ->label(__('gear_checks.next_check'))
                    ->state(fn (EquipmentItem $record) => self::nextCheckLabel($record))
                    ->sortable(query: fn (Builder $query, string $direction) => $query->orderBy('last_checked_at', $direction)),
            ])
            ->defaultSort('name')
            ->searchPlaceholder('Search gear')
            ->emptyStateIcon(Heroicon::OutlinedSpeakerWave)
            ->emptyStateHeading(EmptyText::heading(__('terms.gear.empty_heading')))
            ->emptyStateDescription(EmptyText::body(__('terms.gear.empty_body')))
            ->emptyStateActions([
                CreateAction::make()
                    ->label(__('terms.gear.add'))
                    ->icon(null)
                    ->button(),
            ])
            ->filtersTriggerAction(fn (Action $action) => $action->button()->label('Filters'))
            ->filters([
                Filter::make('due')
                    ->label(__('gear_checks.filter_due'))
                    ->query(fn (Builder $query) => app(EquipmentChecks::class)->due($query)),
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
                // One outline button per row: "Mark brought back" while it is out, otherwise "Edit". The rest sits in the ⋮ menu.
                self::markReturnedAction(
                    fn (EquipmentItem $record) => $record,
                    fn (EquipmentItem $record) => $record->openLoan !== null,
                )->icon(null)->color('primary')->button()->outlined(),
                EditAction::make()
                    ->label('Edit')
                    ->icon(null)
                    ->color('primary')
                    ->button()
                    ->outlined()
                    ->visible(fn (EquipmentItem $record) => $record->openLoan === null),
                ActionGroup::make([
                    Action::make('markChecked')
                        ->label(__('gear_checks.mark'))
                        ->icon(Heroicon::OutlinedClipboardDocumentCheck)
                        ->authorize(fn (EquipmentItem $record): bool => (bool) auth()->user()?->can('check', $record))
                        ->modalHeading(fn (EquipmentItem $record) => __('gear_checks.mark').': '.$record->name)
                        ->schema(self::checkFields())
                        ->action(function (array $data, EquipmentItem $record): void {
                            self::markChecked($record, $data);
                            Notification::make()->success()->title(__('gear_checks.saved'))->send();
                        }),
                    Action::make('editItem')
                        ->label('Edit')
                        ->icon(Heroicon::OutlinedPencilSquare)
                        ->url(fn (EquipmentItem $record) => self::getUrl('edit', ['record' => $record]))
                        ->visible(fn (EquipmentItem $record) => $record->openLoan !== null && self::canEdit($record)),
                    Action::make('qrLabel')
                        ->label('Gear sticker')
                        ->icon(Heroicon::OutlinedQrCode)
                        ->url(fn (EquipmentItem $record) => self::labelsUrl([$record->getKey()]))
                        ->openUrlInNewTab(),
                ])->tooltip('More actions'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('markCheckedBulk')
                        ->label(__('gear_checks.mark'))
                        ->icon(Heroicon::OutlinedClipboardDocumentCheck)
                        ->modalHeading(__('gear_checks.mark'))
                        ->schema(self::checkFields())
                        ->deselectRecordsAfterCompletion()
                        // Rows come from the branch-scoped query; the service still checks each item.
                        ->action(function (Collection $records, array $data): void {
                            $records->each(fn (EquipmentItem $record) => self::markChecked($record, $data));
                            Notification::make()->success()->title(trans_choice('gear_checks.saved_many', $records->count(), ['count' => $records->count()]))->send();
                        }),
                    BulkAction::make('printQrLabels')
                        ->label('Print gear stickers')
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
            ChecksRelationManager::class,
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
