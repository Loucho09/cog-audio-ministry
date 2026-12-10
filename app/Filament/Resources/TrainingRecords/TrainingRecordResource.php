<?php

namespace App\Filament\Resources\TrainingRecords;

use App\Enums\TrainingLevel;
use App\Exceptions\TrainingRecordException;
use App\Filament\Resources\TrainingRecords\Pages\CreateTrainingRecord;
use App\Filament\Resources\TrainingRecords\Pages\EditTrainingRecord;
use App\Filament\Resources\TrainingRecords\Pages\ListTrainingRecords;
use App\Filament\Resources\Users\UserResource;
use App\Filament\Support\EmptyText;
use App\Filament\Support\NameColumn;
use App\Filament\Support\StatusLook;
use App\Models\Skill;
use App\Models\TrainingRecord;
use App\Models\User;
use App\Services\TrainingRecordService;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Exceptions\Halt;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class TrainingRecordResource extends Resource
{
    protected static ?string $model = TrainingRecord::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static string|UnitEnum|null $navigationGroup = 'Gear & Training';

    protected static ?string $navigationLabel = 'Training';

    protected static ?string $modelLabel = 'training';

    /** Sentence case in titles and buttons ("Edit gear item", not "Edit Gear Item"), like the rest of the admin. */
    protected static bool $hasTitleCaseModelLabel = false;

    /** Breadcrumb on create / edit pages: the same short name as the menu. */
    protected static ?string $breadcrumb = 'Training';

    protected static ?int $navigationSort = 2;

    /** Rows are limited in the query so list, edit and URL access are all branch scoped. */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->visibleTo(auth()->user());
    }

    /** Accounts the current admin may pick (same visibility as the users list). */
    private static function visibleUsers(): Builder
    {
        return UserResource::getEloquentQuery()->orderBy('name');
    }

    /** Super-admin sees accounts from every branch, so the label adds the branch. */
    private static function userLabel(?User $user): ?string
    {
        if ($user === null) {
            return null;
        }

        return auth()->user()?->hasRole('super-admin') && $user->branch
            ? "{$user->name} ({$user->branch->name})"
            : $user->name;
    }

    /** @return array<int, string> at most 50 matches */
    private static function searchUsers(Builder $query, string $search): array
    {
        return $query->with('branch')
            ->where('name', 'like', '%'.addcslashes($search, '%_\\').'%')
            ->limit(50)->get()
            ->mapWithKeys(fn (User $u) => [$u->id => self::userLabel($u)])->all();
    }

    private static function memberQuery(): Builder
    {
        return self::visibleUsers()->role('member');
    }

    /** Current value label: any visible account, so an ex-member still shows on edit. */
    private static function visibleUserLabel(mixed $value): ?string
    {
        return self::userLabel(self::visibleUsers()->with('branch')->find($value));
    }

    /** @return array<int, string> */
    private static function skillOptions(?Model $record): array
    {
        return Skill::query()
            ->where(fn (Builder $q) => $q->where('is_active', true)
                ->when($record?->skill_id, fn (Builder $q, $id) => $q->orWhere('id', $id)))
            ->orderBy('sort_order')->orderBy('name')
            ->pluck('name', 'id')->all();
    }

    /** @return array<string, string> */
    private static function levelOptions(): array
    {
        return collect(TrainingLevel::cases())->mapWithKeys(fn (TrainingLevel $l) => [$l->value => $l->label()])->all();
    }

    /** Create through the service: it sets branch and recorded_by and enforces the rules. */
    public static function createViaService(array $data): TrainingRecord
    {
        return self::guard(fn () => app(TrainingRecordService::class)->record(
            auth()->user(),
            User::findOrFail($data['user_id']),
            Skill::findOrFail($data['skill_id']),
            TrainingLevel::from($data['level']),
            CarbonImmutable::parse($data['trained_on'])->startOfDay(),
            filled($data['trainer_id'] ?? null) ? User::findOrFail($data['trainer_id']) : null,
            filled($data['trainer_id'] ?? null) ? null : ($data['trainer_name'] ?? null),
            $data['notes'] ?? null,
        ));
    }

    public static function updateViaService(TrainingRecord $record, array $data): TrainingRecord
    {
        return self::guard(fn () => app(TrainingRecordService::class)->update(auth()->user(), $record, [
            'user_id' => $data['user_id'],
            'skill_id' => $data['skill_id'],
            'level' => $data['level'],
            'trained_on' => $data['trained_on'],
            'trainer_id' => filled($data['trainer_id'] ?? null) ? $data['trainer_id'] : null,
            'trainer_name' => filled($data['trainer_id'] ?? null) ? null : ($data['trainer_name'] ?? null),
            'notes' => $data['notes'] ?? null,
        ]));
    }

    /** Runs a service call; a rule failure becomes a notification and halts the save. */
    private static function guard(callable $call): TrainingRecord
    {
        try {
            return $call();
        } catch (TrainingRecordException $e) {
            Notification::make()->danger()->title('Training not saved')->body($e->getMessage())->send();

            throw new Halt;
        }
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            Select::make('user_id')->label(__('terms.admin_form.member'))
                ->searchable()
                ->getSearchResultsUsing(fn (string $search) => self::searchUsers(self::memberQuery(), $search))
                ->getOptionLabelUsing(fn ($value) => self::visibleUserLabel($value))
                ->required(),
            Select::make('skill_id')->label(__('terms.admin_form.skill'))
                ->options(fn (?Model $record) => self::skillOptions($record))
                ->searchable()->required(),
            Select::make('level')->label(__('terms.admin_form.level'))
                ->options(self::levelOptions())
                ->helperText(__('terms.admin_form.level_hint'))
                ->required()->native(false),
            DatePicker::make('trained_on')->label(__('terms.admin_form.trained_on'))->required()->maxDate(now())->native(false),
            // One trainer field: this switch decides which single field shows. The service still enforces the rule.
            Toggle::make('trainer_is_member')->label(__('terms.admin_form.trainer_is_member'))
                ->helperText(__('terms.admin_form.trainer_is_member_hint'))
                ->default(true)
                ->live()
                ->afterStateHydrated(fn (Toggle $component, ?Model $record) => $record ? $component->state(filled($record->trainer_id)) : null)
                ->columnSpanFull(),
            Select::make('trainer_id')->label(__('terms.admin_form.trainer_member'))
                ->searchable()
                ->getSearchResultsUsing(fn (string $search) => self::searchUsers(self::visibleUsers(), $search))
                ->getOptionLabelUsing(fn ($value) => self::visibleUserLabel($value))
                ->helperText(__('terms.admin_form.trainer_member_hint'))
                ->visible(fn (Get $get) => (bool) $get('trainer_is_member'))
                ->required(fn (Get $get) => (bool) $get('trainer_is_member')),
            TextInput::make('trainer_name')->label(__('terms.admin_form.trainer_name'))->maxLength(120)
                ->helperText(__('terms.admin_form.trainer_name_hint'))
                ->visible(fn (Get $get) => ! $get('trainer_is_member'))
                ->required(fn (Get $get) => ! $get('trainer_is_member')),
            Textarea::make('notes')->label(__('terms.admin_form.notes'))->rows(3)->maxLength(2000)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['member', 'skill', 'trainer']))
            ->columns([
                NameColumn::make('member.name')->label(__('terms.admin_form.member'))
                    ->person()
                    ->details(fn (TrainingRecord $record) => [
                        ['md', $record->skill?->name],
                        ['lg', $record->trained_on?->format('M j, Y')],
                        ['xl', filled($trainer = $record->trainerLabel()) ? __('terms.things.trained_by').' '.$trainer : null],
                    ])
                    ->searchable()->sortable(),
                TextColumn::make('skill.name')->label(__('terms.admin_form.skill'))->sortable()->color('gray')->wrap()->visibleFrom('md'),
                StatusLook::pill(TextColumn::make('level'), fn (TrainingLevel $state) => $state === TrainingLevel::Solo ? StatusLook::Good : StatusLook::Waiting)
                    ->label(__('terms.admin_form.level'))
                    ->formatStateUsing(fn (TrainingLevel $state) => $state->label()),
                TextColumn::make('trained_on')->date('M j, Y')->sortable()
                    ->color('gray')
                    ->extraAttributes(['class' => 'cog-mono'])
                    ->visibleFrom('lg'),
                TextColumn::make('trainer')->label(__('terms.things.trained_by'))
                    ->state(fn (TrainingRecord $record) => $record->trainerLabel())
                    ->color('gray')
                    ->placeholder('-')->visibleFrom('xl'),
            ])
            ->defaultSort('trained_on', 'desc')
            ->emptyStateIcon(Heroicon::OutlinedAcademicCap)
            ->emptyStateHeading(EmptyText::heading(__('terms.training_list.empty_heading')))
            ->emptyStateDescription(EmptyText::body(__('terms.training_list.empty_body')))
            ->emptyStateActions([
                CreateAction::make()
                    ->label(__('terms.training_list.new'))
                    ->icon(null)
                    ->button(),
            ])
            ->filtersTriggerAction(fn (Action $action) => $action->button()->label('Filters'))
            ->filters([
                SelectFilter::make('skill_id')->label('Skill')
                    ->options(fn () => Skill::query()->orderBy('sort_order')->orderBy('name')->pluck('name', 'id')->all()),
                SelectFilter::make('level')->options(self::levelOptions()),
                SelectFilter::make('user_id')->label('Member')->searchable()
                    ->getSearchResultsUsing(fn (string $search) => self::searchUsers(self::memberQuery(), $search))
                    ->getOptionLabelUsing(fn ($value) => self::visibleUserLabel($value)),
                Filter::make('trained_between')
                    ->schema([
                        DatePicker::make('from')->native(false),
                        DatePicker::make('until')->native(false),
                    ])
                    ->query(fn (Builder $query, array $data) => $query
                        ->when($data['from'] ?? null, fn (Builder $q, $d) => $q->whereDate('trained_on', '>=', $d))
                        ->when($data['until'] ?? null, fn (Builder $q, $d) => $q->whereDate('trained_on', '<=', $d))),
            ])
            // One outline button per row; training records have no other row action (no ⋮).
            ->recordActions([
                EditAction::make()
                    ->label('Edit')
                    ->icon(null)
                    ->color('primary')
                    ->button()
                    ->outlined(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTrainingRecords::route('/'),
            'create' => CreateTrainingRecord::route('/create'),
            'edit' => EditTrainingRecord::route('/{record}/edit'),
        ];
    }
}
