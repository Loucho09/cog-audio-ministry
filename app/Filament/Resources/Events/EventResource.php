<?php

namespace App\Filament\Resources\Events;

use App\Enums\EventKind;
use App\Filament\Resources\Events\Pages\CreateEvent;
use App\Filament\Resources\Events\Pages\EditEvent;
use App\Filament\Resources\Events\Pages\ListEvents;
use App\Filament\Resources\Events\Pages\ViewEvent;
use App\Filament\Resources\Events\RelationManagers\AssignmentsRelationManager;
use App\Filament\Support\EmptyText;
use App\Filament\Support\NameColumn;
use App\Filament\Support\StatusLook;
use App\Models\Branch;
use App\Models\DutyRole;
use App\Models\Event;
use App\Models\Service;
use App\Support\BranchSlots;
use BackedEnum;
use Carbon\Carbon;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use UnitEnum;

class EventResource extends Resource
{
    public const DUPLICATE_MESSAGE = 'An event for this service already starts at this time.';

    protected static ?string $model = Event::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static string|UnitEnum|null $navigationGroup = 'Roster';

    protected static ?string $navigationLabel = 'Events';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'event';

    /** Sentence case in titles and buttons ("Edit gear item", not "Edit Gear Item"), like the rest of the admin. */
    protected static bool $hasTitleCaseModelLabel = false;

    /** Rows are limited in the query so list, edit and URL access are all branch scoped. */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->visibleTo(auth()->user());
    }

    /** Non-super-admins always save into their own branch, whatever the request says. */
    public static function forceBranch(array $data): array
    {
        if (! self::isSuperAdmin()) {
            $data['branch_id'] = auth()->user()->branch_id;
        }

        return $data;
    }

    public static function isSuperAdmin(): bool
    {
        return (bool) auth()->user()?->hasRole('super-admin');
    }

    /** Started events are read-only for everyone, super-admin included (Gate::before would otherwise allow it). */
    public static function isLocked(?Event $record): bool
    {
        return $record !== null && $record->hasStarted();
    }

    /** Turns the repeater state into [dutyRoleId => quantity]. */
    public static function quantitiesFrom(array $slots): array
    {
        return collect($slots)
            ->filter(fn ($slot) => filled($slot['duty_role_id'] ?? null))
            ->mapWithKeys(fn ($slot) => [(int) $slot['duty_role_id'] => (int) $slot['quantity']])
            ->all();
    }

    /** The branch the event belongs to: the form branch for super-admins, else the user's own. */
    private static function formBranchId(mixed $formBranchId): ?int
    {
        $id = self::isSuperAdmin() ? $formBranchId : auth()->user()?->branch_id;

        return blank($id) ? null : (int) $id;
    }

    /** Active roles of the branch, plus roles already on this event's slots (even if now inactive). */
    private static function roleQuery(mixed $formBranchId, ?Event $record): ?Builder
    {
        $branchId = self::formBranchId($formBranchId);

        if ($branchId === null) {
            return null;
        }

        $existing = $record?->exists ? $record->dutySlots()->pluck('duty_role_id')->all() : [];

        return DutyRole::query()
            ->where('branch_id', $branchId)
            ->where(fn (Builder $q) => $q->where('is_active', true)->orWhereIn('id', $existing));
    }

    private static function roleOptions(mixed $formBranchId, ?Event $record): array
    {
        return self::roleQuery($formBranchId, $record)?->ordered()->pluck('name', 'id')->all() ?? [];
    }

    private static function roleRule(mixed $formBranchId, ?Event $record): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($formBranchId, $record): void {
            $ok = self::roleQuery($formBranchId, $record)?->whereKey($value)->exists() ?? false;

            if (! $ok) {
                $fail(__('roster.events.role'));
            }
        };
    }

    private static function serviceOptions(mixed $formBranchId): array
    {
        $branchId = self::formBranchId($formBranchId);

        if ($branchId === null) {
            return [];
        }

        return Service::query()->where('branch_id', $branchId)->orderBy('name')->pluck('name', 'id')->all();
    }

    private static function serviceRule(mixed $formBranchId): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($formBranchId): void {
            $branchId = self::formBranchId($formBranchId);

            $ok = $branchId !== null && Service::query()
                ->where('branch_id', $branchId)
                ->whereKey($value)
                ->exists();

            if (! $ok) {
                $fail(__('roster.events.service'));
            }
        };
    }

    /**
     * The service's duty spots (active roles only), as the week board's "Add event" sheet uses them: [dutyRoleId => quantity].
     *
     * @return array<int, int>
     */
    public static function serviceSpots(mixed $formBranchId, mixed $serviceId): array
    {
        $branchId = self::formBranchId($formBranchId);
        $service = $branchId === null || blank($serviceId) ? null : Service::query()->where('branch_id', $branchId)->find($serviceId);

        return $service === null ? [] : $service->dutySlots()
            ->whereHas('dutyRole', fn (Builder $q) => $q->where('branch_id', $branchId)->active())
            ->pluck('quantity', 'duty_role_id')
            ->map(fn ($quantity) => (int) $quantity)
            ->all();
    }

    /**
     * New event: picking a service fills the duty spots with that service's spots, like the week board does, so admins don't add the
     * roles again. Spots the admin already changed by hand stay as they are; the spots can still be edited after.
     */
    private static function fillServiceSpots(Get $get, Set $set, mixed $old, mixed $state, string $operation): void
    {
        if ($operation !== 'create') {
            return;
        }

        $current = self::quantitiesFrom((array) $get('dutySlots'));
        if ($current !== [] && $current !== self::serviceSpots($get('branch_id'), $old)) {
            return;
        }

        $set('dutySlots', collect(self::serviceSpots($get('branch_id'), $state))
            ->mapWithKeys(fn (int $quantity, int $roleId) => [(string) Str::uuid() => ['duty_role_id' => $roleId, 'quantity' => $quantity]])
            ->all());
    }

    /** [name => name] from config('ministry.host_ministries'). */
    private static function hostOptions(): array
    {
        $hosts = config('ministry.host_ministries', []);

        return array_combine($hosts, $hosts);
    }

    private static function isMinistry(mixed $kind): bool
    {
        return ($kind instanceof EventKind ? $kind : EventKind::tryFrom((string) $kind)) === EventKind::Ministry;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('branch_id')
                ->label('Branch')
                ->options(fn () => Branch::query()->orderBy('name')->pluck('name', 'id'))
                ->required()
                ->searchable()
                ->live()
                ->disabled(fn (string $operation) => $operation === 'edit')
                ->visible(fn () => self::isSuperAdmin()),
            Select::make('service_id')
                ->label('Service (optional)')
                ->options(fn (Get $get) => self::serviceOptions($get('branch_id')))
                ->searchable()
                ->live()
                ->afterStateUpdated(fn (Get $get, Set $set, mixed $old, mixed $state, string $operation) => self::fillServiceSpots($get, $set, $old, $state, $operation))
                ->rules([fn (Get $get) => self::serviceRule($get('branch_id'))]),
            TextInput::make('name')->required()->maxLength(255),
            TextInput::make('preacher')
                ->label(__('terms.admin_form.event_preacher'))
                ->maxLength(60)
                ->dehydrateStateUsing(fn (?string $state) => filled($state) ? trim(strip_tags($state)) : null),
            TextInput::make('slot_label')
                ->label(__('terms.admin_form.event_slot'))
                ->helperText(__('terms.admin_form.event_slot_hint'))
                ->maxLength(30)
                ->datalist(fn (Get $get) => BranchSlots::presets(filled($get('branch_id')) ? Branch::find($get('branch_id')) : auth()->user()?->branch))
                ->dehydrateStateUsing(fn (?string $state) => filled($state) && filled($clean = trim(strip_tags($state))) ? $clean : null),
            ToggleButtons::make('kind')
                ->label(__('terms.admin_form.event_kind'))
                ->options(EventKind::options())
                ->default(EventKind::Regular->value)
                ->inline()
                ->required()
                ->live()
                ->rule(Rule::enum(EventKind::class)),
            Select::make('host_ministry')
                ->label(__('terms.admin_form.event_host'))
                ->helperText(__('terms.admin_form.event_host_hint'))
                ->options(fn () => self::hostOptions())
                ->visible(fn (Get $get) => self::isMinistry($get('kind')))
                ->required(fn (Get $get) => self::isMinistry($get('kind')))
                ->rule(fn () => Rule::in(config('ministry.host_ministries', []))),
            DateTimePicker::make('starts_at')->label('Starts at')->timezone(config('app.timezone'))->seconds(false)->required()->live()
                ->rules([fn (string $operation) => function (string $attribute, mixed $value, Closure $fail) use ($operation): void {
                    // New events must be in the future; edits are guarded by the roster service.
                    if ($operation === 'create' && filled($value) && Carbon::parse($value, config('app.timezone'))->lessThanOrEqualTo(now())) {
                        $fail(__('roster.events.future'));
                    }
                }])
                ->rules([fn (Get $get, ?Event $record) => function (string $attribute, mixed $value, Closure $fail) use ($get, $record): void {
                    if (blank($value) || blank($get('service_id'))) {
                        return;
                    }

                    $taken = Event::serviceStartTaken($get('service_id'), Carbon::parse($value, config('app.timezone')), $record?->exists ? $record->getKey() : null);

                    if ($taken) {
                        $fail(self::DUPLICATE_MESSAGE);
                    }
                }]),
            DateTimePicker::make('ends_at')->label('Ends at')->timezone(config('app.timezone'))->seconds(false)->required()->after('starts_at'),
            Textarea::make('notes')->label(__('terms.admin_form.event_notes'))->rows(3)->maxLength(2000),
            Repeater::make('dutySlots')
                ->label(__('terms.admin_form.event_spots'))
                ->helperText(__('terms.admin_form.event_spots_hint'))
                ->addActionLabel(__('terms.admin_form.event_add_spot'))
                ->defaultItems(0)
                ->columns(2)
                ->schema([
                    Select::make('duty_role_id')
                        ->label(__('terms.admin_form.event_spot'))
                        ->helperText(__('terms.admin_form.event_spot_hint'))
                        ->options(fn (Get $get, ?Event $record) => self::roleOptions($get('../../branch_id'), $record))
                        ->required()
                        ->distinct()
                        ->searchable()
                        ->rules([fn (Get $get, ?Event $record) => self::roleRule($get('../../branch_id'), $record)]),
                    TextInput::make('quantity')
                        ->label(__('terms.admin_form.event_how_many'))
                        ->helperText(__('terms.admin_form.event_how_many_hint'))
                        ->required()
                        ->integer()
                        ->minValue(1)
                        ->maxValue(20)
                        ->default(1),
                ]),
        ]);
    }

    private static function startsLabel(Event $record): string
    {
        return $record->starts_at->timezone(config('app.timezone'))->format('D, M j · g:i A');
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query
                ->with('branch')
                ->withCount(['assignments as filled_count' => fn ($q) => $q->active()])
                ->withSum('dutySlots as needed_sum', 'quantity'))
            ->columns([
                NameColumn::make('name')->searchable()->sortable()
                    ->ringIcon(Heroicon::OutlinedCalendarDays)
                    ->details(fn (Event $record) => [
                        ['md', self::startsLabel($record)],
                        ['lg', $record->kindLabel()],
                        ['lg', self::isSuperAdmin() ? $record->branch?->name : null],
                    ]),
                // Kind: empty for regular services. Plain words, because it is not a status.
                TextColumn::make('kind')
                    ->label(__('terms.admin_form.event_kind'))
                    ->state(fn (Event $record) => $record->kindLabel())
                    ->color('gray')
                    ->wrap()
                    ->visibleFrom('lg'),
                TextColumn::make('preacher')
                    ->label(__('terms.admin_form.event_preacher'))
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('slot_label')
                    ->label(__('terms.admin_form.event_slot'))
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('branch.name')->label('Branch')->visible(fn () => self::isSuperAdmin())->visibleFrom('lg'),
                TextColumn::make('starts_at')
                    ->label('Starts')
                    ->dateTime('D, M j · g:i A')
                    ->color('gray')
                    ->extraAttributes(['class' => 'cog-mono'])
                    ->sortable()
                    ->visibleFrom('md'),
                // Every spot filled, spots still empty, or no spots set yet.
                StatusLook::pill(TextColumn::make('filled'), fn ($state, Event $record) => match (true) {
                    (int) $record->needed_sum === 0 => StatusLook::Waiting,
                    (int) $record->filled_count >= (int) $record->needed_sum => StatusLook::Good,
                    default => StatusLook::NeedsYou,
                })
                    ->label('Spots filled')
                    ->state(fn (Event $record) => ((int) $record->filled_count).' / '.((int) $record->needed_sum))
                    ->formatStateUsing(fn (string $state) => __('terms.lists.spots_filled', ['spots' => $state])),
            ])
            ->emptyStateIcon(Heroicon::OutlinedCalendarDays)
            ->emptyStateHeading(EmptyText::heading('No events yet'))
            ->emptyStateDescription(EmptyText::body(__('Add one event, or use ":action" to fill a month from your service times.', ['action' => __('terms.board.create_month')])))
            ->emptyStateActions([
                CreateAction::make()
                    ->label('Add event')
                    ->icon(null)
                    ->button(),
            ])
            ->filtersTriggerAction(fn (Action $action) => $action->button()->label('Filters'))
            // Newest first for past events; upcoming stays ascending.
            ->defaultSort('starts_at', fn ($livewire) => ($livewire->tableFilters['timing']['value'] ?? 'upcoming') === 'past' ? 'desc' : 'asc')
            ->filters([
                SelectFilter::make('branch_id')
                    ->label('Branch')
                    ->options(fn () => Branch::query()->orderBy('name')->pluck('name', 'id'))
                    ->visible(fn () => self::isSuperAdmin()),
                SelectFilter::make('kind')
                    ->label(__('terms.admin_form.event_kind'))
                    ->options(EventKind::options()),
                SelectFilter::make('timing')
                    ->label('When')
                    ->options(['upcoming' => 'Upcoming', 'past' => 'Past'])
                    ->default('upcoming')
                    ->selectablePlaceholder(false)
                    ->query(fn (Builder $query, array $data) => match ($data['value'] ?? null) {
                        'past' => $query->where('events.ends_at', '<', now()),
                        'upcoming' => $query->where('events.ends_at', '>=', now()),
                        default => $query,
                    }),
            ])
            ->recordUrl(fn (Event $record) => self::isLocked($record)
                ? self::getUrl('view', ['record' => $record])
                : self::getUrl('edit', ['record' => $record]))
            ->recordActions([
                // One outline button per row: "Open" for started (read-only) events, "Edit" otherwise. Delete sits in the ⋮ menu.
                ViewAction::make()
                    ->label('Open')
                    ->icon(null)
                    ->color('primary')
                    ->button()
                    ->outlined()
                    ->visible(fn (Event $record) => self::isLocked($record)),
                EditAction::make()
                    ->label('Edit')
                    ->icon(null)
                    ->color('primary')
                    ->button()
                    ->outlined()
                    ->hidden(fn (Event $record) => self::isLocked($record)),
                ActionGroup::make([
                    DeleteAction::make()->modalDescription('This also removes every duty assigned for this event.')->hidden(fn (Event $record) => self::isLocked($record)),
                ])->tooltip('More actions'),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            AssignmentsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListEvents::route('/'),
            'create' => CreateEvent::route('/create'),
            'view' => ViewEvent::route('/{record}'),
            'edit' => EditEvent::route('/{record}/edit'),
        ];
    }

    /** Attributes the update service accepts, from validated form data. */
    public static function attributesFrom(array $data): array
    {
        return Arr::only($data, ['name', 'preacher', 'slot_label', 'kind', 'host_ministry', 'starts_at', 'ends_at', 'notes', 'service_id']);
    }
}
