<?php

namespace App\Filament\Resources\Branches;

use App\Filament\Resources\Branches\Pages\CreateBranch;
use App\Filament\Resources\Branches\Pages\EditBranch;
use App\Filament\Resources\Branches\Pages\ListBranches;
use App\Filament\Support\EmptyText;
use App\Filament\Support\NameColumn;
use App\Models\Branch;
use App\Models\DutyAssignment;
use App\Models\DutyRole;
use App\Models\GalleryImage;
use App\Models\JoinApplication;
use App\Models\TeamMember;
use App\Services\ArrivalAlerts;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Enums\TextSize;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use UnitEnum;

class BranchResource extends Resource
{
    protected static ?string $model = Branch::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    protected static string|UnitEnum|null $navigationGroup = 'Setup';

    protected static ?string $navigationLabel = 'Branches';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'branch';

    /** Sentence case in titles and buttons ("Edit gear item", not "Edit Gear Item"), like the rest of the admin. */
    protected static bool $hasTitleCaseModelLabel = false;

    public static function shouldRegisterNavigation(): bool
    {
        return (bool) auth()->user()?->hasRole('super-admin');
    }

    /** Staff only ever see their own branch; super-admin sees all. */
    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $user = auth()->user();

        return $user?->hasRole('super-admin') ? $query : $query->whereKey($user?->branch_id ?? 0);
    }

    /** Returns a reason why the branch cannot be deleted, or null when it can. */
    public static function deleteBlocker(Branch $branch): ?string
    {
        if ($branch->is_main) {
            return 'The main branch cannot be deleted. Make another branch the main one first.';
        }
        if ($branch->users()->exists()) {
            return "{$branch->name} still has users. Move or remove them first.";
        }
        if ($branch->services()->exists()) {
            return "{$branch->name} still has services. Remove them first.";
        }
        if ($branch->events()->exists()) {
            return "{$branch->name} still has events. Remove them first.";
        }
        if (JoinApplication::where('branch_id', $branch->id)->exists()) {
            return "This branch still has join applications. Review or move them before deleting {$branch->name}.";
        }
        // duty_roles cascade on delete, which would silently wipe the roster setup.
        if (DutyRole::where('branch_id', $branch->id)->exists()) {
            return "This branch still has duty roles. Remove them first so the roster setup isn't lost with {$branch->name}.";
        }
        if (DutyAssignment::where('branch_id', $branch->id)->exists()) {
            return "This branch still has duty assignments. Remove them first so the duty history isn't lost with {$branch->name}.";
        }
        // nullOnDelete would turn these into "all churches" records, so block instead.
        if (GalleryImage::where('branch_id', $branch->id)->exists()
            || TeamMember::where('branch_id', $branch->id)->exists()) {
            return "{$branch->name} still has gallery photos or team members. Move or remove them first.";
        }

        return null;
    }

    /** Saves a branch; a branch marked main becomes the only main branch (atomic). */
    public static function persist(?Branch $record, array $data): Branch
    {
        return DB::transaction(function () use ($record, $data) {
            $isMain = (bool) ($data['is_main'] ?? false);
            unset($data['is_main']);

            $branch = $record ?? new Branch;
            $branch->fill($data);
            $branch->is_main = $isMain;
            $branch->save();

            if ($isMain) {
                Branch::query()->whereKeyNot($branch->getKey())->where('is_main', true)->update(['is_main' => false]);
            }

            return $branch;
        });
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Group::make([
                    Section::make('Details')
                        ->description('The branch name and the short name used in its web address.')
                        ->icon(Heroicon::OutlinedBuildingOffice2)
                        ->columns(2)
                        ->schema([
                            TextInput::make('name')
                                ->required()
                                ->maxLength(255)
                                ->unique(ignoreRecord: true)
                                ->prefixIcon(Heroicon::OutlinedBuildingLibrary)
                                ->live(onBlur: true)
                                ->afterStateUpdated(function (Get $get, Set $set, ?Model $record, ?string $state) {
                                    if (! $record && blank($get('slug'))) {
                                        $set('slug', Str::slug((string) $state));
                                    }
                                }),
                            TextInput::make('slug')
                                ->label('Web address name')
                                ->required()
                                ->maxLength(255)
                                ->alphaDash()
                                ->unique(ignoreRecord: true)
                                ->disabled(fn (string $operation) => $operation === 'edit')
                                ->dehydrated(fn (string $operation) => $operation !== 'edit')
                                ->helperText(fn (string $operation) => $operation === 'edit' ? 'The web address name is fixed once the branch is created.' : 'Filled in from the name. Small letters, numbers and dashes only.')
                                ->prefixIcon(Heroicon::OutlinedLink),
                            Toggle::make('is_main')
                                ->label('Main branch')
                                ->columnSpanFull()
                                ->helperText('Only one branch can be the main one.')
                                ->rules([
                                    fn (?Model $record): Closure => function (string $attribute, mixed $value, Closure $fail) use ($record): void {
                                        if ($record?->is_main && ! $value
                                            && ! Branch::query()->whereKeyNot($record->getKey())->where('is_main', true)->exists()) {
                                            $fail('There must be one main branch. Mark another branch as main instead.');
                                        }
                                    },
                                ]),
                        ]),
                    Section::make('Contact')
                        ->description('Where people can find and reach this branch (all optional).')
                        ->icon(Heroicon::OutlinedPhone)
                        ->columns(2)
                        ->schema([
                            TextInput::make('address')
                                ->maxLength(255)
                                ->columnSpanFull()
                                ->prefixIcon(Heroicon::OutlinedMapPin),
                            TextInput::make('contact_number')
                                ->maxLength(255)
                                ->prefixIcon(Heroicon::OutlinedPhone),
                            TextInput::make('email')
                                ->email()
                                ->maxLength(255)
                                ->prefixIcon(Heroicon::OutlinedEnvelope),
                            TextInput::make('facebook_url')
                                ->label('Facebook page link')
                                ->helperText('Starts with https://')
                                ->url()
                                ->rule('starts_with:https://')
                                ->maxLength(255)
                                ->columnSpanFull()
                                ->prefixIcon(Heroicon::OutlinedGlobeAlt),
                        ]),
                    Section::make('Map')
                        ->description('Where this branch shows on the homepage map (all optional). A branch without a location is listed but not pinned.')
                        ->icon(Heroicon::OutlinedMap)
                        ->columns(2)
                        ->schema([
                            TextInput::make('latitude')
                                ->numeric()
                                ->minValue(-90)
                                ->maxValue(90)
                                ->requiredWith('longitude')
                                ->helperText('For example 14.3295571')
                                ->prefixIcon(Heroicon::OutlinedMapPin),
                            TextInput::make('longitude')
                                ->numeric()
                                ->minValue(-180)
                                ->maxValue(180)
                                ->requiredWith('latitude')
                                ->helperText('For example 120.9408217')
                                ->prefixIcon(Heroicon::OutlinedMapPin),
                            TextInput::make('map_url')
                                ->label('Google Maps link')
                                ->helperText('A Google Maps link starting with https://, like https://maps.app.goo.gl/…')
                                ->maxLength(255)
                                ->rules([
                                    fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                                        if (filled($value) && ! Branch::isAllowedMapUrl((string) $value)) {
                                            $fail('Use a Google Maps link that starts with https://.');
                                        }
                                    },
                                ])
                                ->columnSpanFull()
                                ->prefixIcon(Heroicon::OutlinedLink),
                            TextInput::make('logo_path')
                                ->label('Logo image')
                                ->helperText('A file in the public folder, like images/churches/trece.webp. Empty uses the Church of God logo.')
                                ->maxLength(255)
                                ->rules([
                                    fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                                        if (filled($value) && ! Branch::isSafeLogoPath((string) $value)) {
                                            $fail('Use a file path like images/churches/trece.webp (letters, numbers, dashes, dots and slashes only).');
                                        }
                                    },
                                ])
                                ->columnSpanFull()
                                ->prefixIcon(Heroicon::OutlinedPhoto),
                        ]),
                    self::arrivalSection(),
                ])->columnSpan(fn (string $operation) => $operation === 'edit' ? ['default' => 3, 'lg' => 2] : 'full'),
                self::summary(),
            ]);
    }

    /** Church arrival alerts (brain/Features/arrival-alerts.md): the welcome members' phones show when they arrive here. */
    protected static function arrivalSection(): Section
    {
        return Section::make('Arrival welcome')
            ->description('A short welcome on the phones of members who turned arrival alerts on, when they arrive near this church. It uses the map location above. Phones only send which church and when, never a location.')
            ->icon(Heroicon::OutlinedBellAlert)
            ->columns(2)
            ->collapsible()
            ->schema([
                Toggle::make('arrival_alerts_on')
                    ->label('Send a welcome when members arrive')
                    ->helperText('Needs the map location above.')
                    ->columnSpanFull(),
                Select::make('arrival_radius')
                    ->label('Distance')
                    ->options(collect(Branch::ARRIVAL_RADII)->mapWithKeys(fn (int $m) => [$m => $m.' meters'])->all())
                    ->default(100)
                    ->selectablePlaceholder(false)
                    ->required(),
                Select::make('arrival_cooldown_hours')
                    ->label('At most once every')
                    ->options(collect(Branch::ARRIVAL_COOLDOWNS)->mapWithKeys(fn (int $h) => [$h => $h.' hours'])->all())
                    ->default(12)
                    ->selectablePlaceholder(false)
                    ->required(),
                TextInput::make('arrival_title')
                    ->label('Title')
                    ->placeholder('Empty: Welcome to (church name)')
                    ->maxLength(80)
                    ->columnSpanFull(),
                Textarea::make('arrival_message')
                    ->label('Message')
                    ->placeholder('Empty: a short general welcome')
                    ->maxLength(240)
                    ->rows(2)
                    ->columnSpanFull(),
                TextInput::make('arrival_link')
                    ->label('Opens when tapped (optional)')
                    ->helperText('A page of this site like /schedule, or a link starting with https://. Empty opens the app.')
                    ->maxLength(255)
                    ->rules([
                        fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                            if (filled($value) && ! ArrivalAlerts::isAllowedLink((string) $value)) {
                                $fail('Use a page like /schedule or a link that starts with https://.');
                            }
                        },
                    ])
                    ->columnSpanFull()
                    ->prefixIcon(Heroicon::OutlinedLink),
            ]);
    }

    /** Read-only side card on the edit page. */
    protected static function summary(): Section
    {
        return Section::make('Summary')
            ->icon(Heroicon::OutlinedBuildingOffice2)
            ->visible(fn (string $operation) => $operation === 'edit')
            ->columnSpan(['default' => 3, 'lg' => 1])
            ->columns(2)
            ->schema([
                TextEntry::make('summary_name')
                    ->columnSpanFull()
                    ->hiddenLabel()
                    ->weight(FontWeight::Bold)
                    ->size(TextSize::Large)
                    ->state(fn (Branch $record) => $record->name),
                TextEntry::make('summary_main')
                    ->columnSpanFull()
                    ->hiddenLabel()
                    ->badge()
                    ->color('primary')
                    ->icon(Heroicon::OutlinedStar)
                    ->state(fn (Branch $record) => $record->is_main ? 'Main branch' : null),
                TextEntry::make('summary_members')
                    ->label('Accounts')
                    ->icon(Heroicon::OutlinedUsers)
                    ->state(fn (Branch $record) => $record->users()->count()),
                TextEntry::make('summary_services')
                    ->label('Services')
                    ->icon(Heroicon::OutlinedRectangleStack)
                    ->state(fn (Branch $record) => $record->services()->count()),
                TextEntry::make('summary_created')
                    ->label('Created')
                    ->state(fn (Branch $record) => $record->created_at)
                    ->date('M j, Y'),
                TextEntry::make('summary_updated')
                    ->label('Last updated')
                    ->state(fn (Branch $record) => $record->updated_at)
                    ->since(),
            ]);
    }

    private static function accountsLabel(int $count): string
    {
        return trans_choice('terms.branches_list.accounts', $count, ['count' => $count]);
    }

    private static function servicesLabel(int $count): string
    {
        return trans_choice('terms.branches_list.services', $count, ['count' => $count]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->withCount(['users', 'services']))
            // A real table (not Split/Stack) so every column lines up under its header,
            // whatever actions a row has. Less important columns hide on small screens.
            ->columns([
                NameColumn::make('name')
                    ->label('Name')
                    ->ringIcon(Heroicon::OutlinedBuildingOffice2)
                    ->details(fn (Branch $record) => [
                        $record->slug,
                        ['lg', $record->address ?: 'No address yet'],
                        ['md', self::accountsLabel((int) $record->users_count)],
                        ['lg', self::servicesLabel((int) $record->services_count)],
                        ['xl', $record->contact_number, 'md'],
                        ['xl', $record->email, 'md'],
                    ])
                    ->searchable()
                    ->sortable(),
                // Pill on the main branch only.
                TextColumn::make('main_badge')
                    ->label('Main')
                    ->badge()
                    ->color('primary')
                    ->icon(Heroicon::OutlinedStar)
                    ->state(fn (Branch $record) => $record->is_main ? __('terms.branches_list.main') : null)
                    // Empty cell when not the main branch: no row link to click.
                    ->disabledClick(fn (Branch $record) => ! $record->is_main),
                TextColumn::make('address')
                    ->label('Address')
                    ->color('gray')
                    ->placeholder('No address yet')
                    ->wrap()
                    ->visibleFrom('lg'),
                TextColumn::make('contact_number')
                    ->label('Contact')
                    ->color('gray')
                    ->extraAttributes(['class' => 'cog-mono'])
                    ->copyable()
                    ->copyMessage('Number copied')
                    ->placeholder('No number yet')
                    ->visibleFrom('xl'),
                TextColumn::make('email')
                    ->label('Email')
                    ->color('gray')
                    ->copyable()
                    ->copyMessage('Email copied')
                    ->placeholder('No email yet')
                    ->visibleFrom('xl'),
                TextColumn::make('users_count')
                    ->label('Accounts')
                    ->color('gray')
                    ->extraAttributes(['class' => 'cog-mono'])
                    ->formatStateUsing(fn ($state) => self::accountsLabel((int) $state))
                    ->sortable()
                    ->visibleFrom('md'),
                TextColumn::make('services_count')
                    ->label('Services')
                    ->color('gray')
                    ->extraAttributes(['class' => 'cog-mono'])
                    ->formatStateUsing(fn ($state) => self::servicesLabel((int) $state))
                    ->sortable()
                    ->visibleFrom('lg'),
            ])
            ->defaultSort('name')
            ->searchPlaceholder('Search branches')
            ->paginated([10, 25, 50, 100])
            ->emptyStateIcon(Heroicon::OutlinedBuildingOffice2)
            ->emptyStateHeading(EmptyText::heading(__('terms.branches_list.empty_heading')))
            ->emptyStateDescription(EmptyText::body(__('terms.branches_list.empty_body')))
            ->emptyStateActions([
                CreateAction::make()
                    ->label(__('terms.branches_list.add'))
                    ->icon(null)
                    ->button(),
            ])
            ->filtersTriggerAction(fn (Action $action) => $action->button()->label('Filters'))
            // One outline button per row; Delete sits in the ⋮ menu with the same safety checks as the edit page.
            ->recordActions([
                EditAction::make()
                    ->label('Edit')
                    ->icon(null)
                    ->color('primary')
                    ->button()
                    ->outlined(),
                ActionGroup::make([
                    DeleteAction::make()
                        ->hidden(fn (Branch $record) => $record->is_main)
                        ->before(function (DeleteAction $action, Branch $record) {
                            if ($reason = self::deleteBlocker($record)) {
                                Notification::make()->danger()->title('Cannot delete')->body($reason)->send();
                                $action->cancel();
                            }
                        }),
                ])->tooltip('More actions'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->authorizeIndividualRecords('delete')
                        ->before(function (DeleteBulkAction $action, $records) {
                            foreach ($records as $record) {
                                if ($reason = self::deleteBlocker($record)) {
                                    Notification::make()->danger()->title('Cannot delete')->body($reason)->send();
                                    $action->cancel();
                                }
                            }
                        }),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListBranches::route('/'),
            'create' => CreateBranch::route('/create'),
            'edit' => EditBranch::route('/{record}/edit'),
        ];
    }
}
