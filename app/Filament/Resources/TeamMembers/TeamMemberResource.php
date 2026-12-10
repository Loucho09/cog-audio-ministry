<?php

namespace App\Filament\Resources\TeamMembers;

use App\Filament\Resources\TeamMembers\Pages\CreateTeamMember;
use App\Filament\Resources\TeamMembers\Pages\EditTeamMember;
use App\Filament\Resources\TeamMembers\Pages\ListTeamMembers;
use App\Filament\Support\ApprovalNotice;
use App\Filament\Support\EmptyText;
use App\Filament\Support\NameColumn;
use App\Filament\Support\PhotoColumn;
use App\Filament\Support\PublishStatus;
use App\Filament\Support\Ring;
use App\Models\Branch;
use App\Models\TeamMember;
use App\Support\PublishGuard;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Enums\TextSize;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;
use UnitEnum;

class TeamMemberResource extends Resource
{
    protected static ?string $model = TeamMember::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static string|UnitEnum|null $navigationGroup = 'Setup';

    protected static ?string $navigationLabel = 'Team';

    protected static ?int $navigationSort = 4;

    protected static ?string $modelLabel = 'team member';

    /** Sentence case in titles and buttons ("Edit gear item", not "Edit Gear Item"), like the rest of the admin. */
    protected static bool $hasTitleCaseModelLabel = false;

    /** Breadcrumb on create / edit pages: the same short name as the menu. */
    protected static ?string $breadcrumb = 'Team';

    /** Staff see their own branch rows plus global rows (null branch_id), matching the policy view(). */
    public static function getEloquentQuery(): Builder
    {
        $user = auth()->user();
        $query = parent::getEloquentQuery();

        if ($user === null || self::isSuperAdmin()) {
            return $query->visibleTo($user);
        }

        return $query->where(fn (Builder $q) => $q
            ->whereNull('team_members.branch_id')
            ->orWhere('team_members.branch_id', $user->branch_id));
    }

    /** Non-super-admins always save into their own branch, whatever the request says. */
    public static function forceBranch(array $data): array
    {
        if (! self::isSuperAdmin()) {
            $data['branch_id'] = auth()->user()->branch_id;
        }

        return $data;
    }

    /** Server-side publish rule (see PublishGuard). */
    public static function guardPublishing(array $data, ?TeamMember $record = null): array
    {
        return PublishGuard::apply($data, $record, ['name', 'role_title', 'photo_path', 'is_full_time', 'is_featured']);
    }

    private static function isSuperAdmin(): bool
    {
        return (bool) auth()->user()?->hasRole('super-admin');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                ApprovalNotice::note(),
                Group::make([
                    Section::make('Profile')
                        ->description('Who they are and how they look on the site.')
                        ->icon(Heroicon::OutlinedIdentification)
                        ->columns(2)
                        ->schema([
                            TextInput::make('name')
                                ->required()
                                ->maxLength(255)
                                ->prefixIcon(Heroicon::OutlinedUser),
                            TextInput::make('role_title')
                                ->label('Role or title')
                                ->maxLength(255)
                                ->prefixIcon(Heroicon::OutlinedBriefcase),
                            FileUpload::make('photo_path')
                                ->label('Photo')
                                ->columnSpanFull()
                                ->disk('public')
                                ->directory('team')
                                ->image()
                                ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                                ->imageResizeMode('cover')
                                ->imageResizeTargetWidth('400')
                                ->imageResizeTargetHeight('400')
                                ->maxSize(4096)
                                ->helperText('JPG, PNG or WebP, up to 4 MB. On edit, leave empty to keep the current photo.'),
                        ]),
                    Section::make('Display')
                        ->description('How this person appears in the team section.')
                        ->icon(Heroicon::OutlinedSparkles)
                        ->columns(2)
                        ->schema([
                            Toggle::make('is_full_time')
                                ->label('Full-time')
                                ->helperText('Full-time members are listed first.'),
                            Toggle::make('is_featured')
                                ->label('Featured on homepage')
                                ->helperText('Shown in Meet the Team when that section is switched on.'),
                            TextInput::make('sort_order')
                                ->label('Order in the team list')
                                ->helperText('Lower numbers show first.')
                                ->numeric()
                                ->minValue(0)
                                ->default(0)
                                ->prefixIcon(Heroicon::OutlinedArrowsUpDown),
                        ]),
                    Section::make('Access and publishing')
                        ->description('Which church this person belongs to, and whether the public can see them.')
                        ->icon(Heroicon::OutlinedShieldCheck)
                        ->columns(2)
                        ->visible(fn () => self::isSuperAdmin())
                        ->schema([
                            Select::make('branch_id')
                                ->label('Branch')
                                ->placeholder('All churches')
                                ->helperText('Leave empty to show this person for all churches.')
                                ->options(fn () => Branch::query()->orderBy('name')->pluck('name', 'id'))
                                ->searchable()
                                ->prefixIcon(Heroicon::OutlinedBuildingLibrary)
                                ->visible(fn () => self::isSuperAdmin()),
                            Toggle::make('is_published')
                                ->label('Published')
                                ->helperText('Visible on the public homepage. Only a super-admin can publish.')
                                ->default(true)
                                ->visible(fn () => self::isSuperAdmin()),
                        ]),
                ])->columnSpan(fn (string $operation) => $operation === 'edit' ? ['default' => 3, 'lg' => 2] : 'full'),
                self::summary(),
            ]);
    }

    /** Read-only side card on the edit page. */
    protected static function summary(): Section
    {
        return Section::make('Summary')
            ->icon(Heroicon::OutlinedUserCircle)
            ->visible(fn (string $operation) => $operation === 'edit')
            ->columnSpan(['default' => 3, 'lg' => 1])
            ->columns(2)
            ->schema([
                ImageEntry::make('summary_photo')
                    ->columnSpanFull()
                    ->hiddenLabel()
                    ->circular()
                    ->imageSize(72)
                    ->state(fn (TeamMember $record) => $record->photo_url ? url($record->photo_url) : null)
                    ->visible(fn (?TeamMember $record) => filled($record?->photo_url)),
                TextEntry::make('summary_ring')
                    ->columnSpanFull()
                    ->hiddenLabel()
                    ->state(fn (TeamMember $record) => new HtmlString(Ring::person($record->name)))
                    ->visible(fn (?TeamMember $record) => blank($record?->photo_url)),
                TextEntry::make('summary_name')
                    ->columnSpanFull()
                    ->hiddenLabel()
                    ->weight(FontWeight::Bold)
                    ->size(TextSize::Large)
                    ->state(fn (TeamMember $record) => $record->name),
                TextEntry::make('summary_role')
                    ->columnSpanFull()
                    ->hiddenLabel()
                    ->color('gray')
                    ->state(fn (TeamMember $record) => $record->role_title ?: 'No role title yet'),
                TextEntry::make('summary_branch')
                    ->label('Branch')
                    ->columnSpanFull()
                    ->icon(Heroicon::OutlinedBuildingLibrary)
                    ->state(fn (TeamMember $record) => $record->branch?->name ?? 'All churches'),
                PublishStatus::entry(),
                TextEntry::make('summary_updated')
                    ->label('Last updated')
                    ->state(fn (TeamMember $record) => $record->updated_at)
                    ->since(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            // Photo cards: 4 in a row on PC, 2 or 3 on tablet, 1 on phone (look: admin-lists.css, "Photo cards").
            ->contentGrid(['sm' => 2, 'lg' => 3, 'xl' => 4])
            ->columns([
                Stack::make([
                    // The name is the next line of the same link, so the photo itself says nothing to screen readers.
                    PhotoColumn::make('photo_path')
                        ->label('Photo')
                        ->state(fn (TeamMember $record) => $record->photo_url ? url($record->photo_url) : null)
                        ->person(fn (TeamMember $record) => $record->name),
                    NameColumn::make('name')
                        ->label('Name')
                        ->details(fn (TeamMember $record) => [$record->role_title ?: __('terms.team_list.no_role')])
                        ->searchable(['name', 'role_title'])
                        ->sortable(),
                    TextColumn::make('branch.name')
                        ->label('Branch')
                        ->color('gray')
                        ->placeholder('All churches'),
                    // Featured = shown on the homepage, Full-time = a neutral fact.
                    TextColumn::make('highlights')
                        ->label('Shown as')
                        ->badge()
                        ->state(fn (TeamMember $record) => array_values(array_filter([
                            $record->is_featured ? __('terms.team_list.featured') : null,
                            $record->is_full_time ? __('terms.team_list.full_time') : null,
                        ])))
                        ->color(fn (string $state) => $state === __('terms.team_list.featured') ? 'primary' : 'gray')
                        ->icon(fn (string $state) => $state === __('terms.team_list.featured') ? Heroicon::OutlinedStar : Heroicon::OutlinedBriefcase),
                    PublishStatus::column(),
                ]),
            ])
            ->defaultSort('sort_order')
            // Reordering writes to every listed row, including global ones, so it is super-admin only.
            ->reorderable('sort_order', fn () => self::isSuperAdmin())
            ->searchPlaceholder('Search name or role')
            ->paginated([10, 25, 50, 100])
            ->emptyStateIcon(Heroicon::OutlinedUserGroup)
            ->emptyStateHeading(EmptyText::heading(__('terms.team_list.empty_heading')))
            ->emptyStateDescription(EmptyText::body(__('terms.team_list.empty_body')))
            ->emptyStateActions([
                CreateAction::make()
                    ->label(__('terms.team_list.add'))
                    ->icon(null)
                    ->button(),
            ])
            ->filters([
                SelectFilter::make('branch_id')
                    ->label('Branch')
                    ->options(fn () => Branch::query()->orderBy('name')->pluck('name', 'id'))
                    ->visible(fn () => self::isSuperAdmin()),
                TernaryFilter::make('is_published')->label('Published'),
                Filter::make('pending_approval')
                    ->label('Pending approval')
                    ->query(fn (Builder $query) => $query->where('team_members.is_published', false))
                    ->visible(fn () => self::isSuperAdmin()),
            ])
            ->filtersTriggerAction(fn (Action $action) => $action->button()->label('Filters'))
            // One outline button per row: Edit, or a greyed Edit on shared people the admin cannot change. Delete sits in the ⋮ menu.
            ->recordActions([
                EditAction::make()
                    ->label('Edit')
                    ->icon(null)
                    ->color('primary')
                    ->button()
                    ->outlined(),
                // Shared people a branch admin cannot change: a greyed "Edit" that says why (one button on every row).
                Action::make('locked')
                    ->label('Edit')
                    ->color('gray')
                    ->button()
                    ->outlined()
                    ->disabled()
                    ->tooltip(__('terms.team_list.locked'))
                    ->visible(fn (TeamMember $record) => ! self::canEdit($record)),
                ActionGroup::make([
                    DeleteAction::make(),
                ])->tooltip('More actions'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()->authorizeIndividualRecords('delete'),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTeamMembers::route('/'),
            'create' => CreateTeamMember::route('/create'),
            'edit' => EditTeamMember::route('/{record}/edit'),
        ];
    }
}
