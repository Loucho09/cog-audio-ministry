<?php

namespace App\Filament\Resources\Announcements;

use App\Filament\Resources\Announcements\Pages\CreateAnnouncement;
use App\Filament\Resources\Announcements\Pages\EditAnnouncement;
use App\Filament\Resources\Announcements\Pages\ListAnnouncements;
use App\Models\Announcement;
use App\Models\Branch;
use BackedEnum;
use Carbon\Carbon;
use Closure;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class AnnouncementResource extends Resource
{
    protected static ?string $model = Announcement::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMegaphone;

    protected static string|UnitEnum|null $navigationGroup = 'Roster';

    protected static ?string $navigationLabel = 'Announcements';

    protected static ?string $modelLabel = 'announcement';

    /** Rows are limited in the query so list, edit and URL access are all branch scoped. */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->visibleTo(auth()->user());
    }

    public static function isSuperAdmin(): bool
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
        return $schema->components([
            Select::make('branch_id')
                ->label('Branch')
                ->options(fn () => Branch::query()->orderBy('name')->pluck('name', 'id'))
                ->placeholder('All branches')
                ->helperText('Leave empty to post to every branch.')
                ->searchable()
                ->visible(fn () => self::isSuperAdmin()),
            TextInput::make('title')->required()->maxLength(120),
            Textarea::make('body')
                ->required()
                ->rows(6)
                ->maxLength(2000)
                ->helperText('Plain text. Line breaks are kept.'),
            DateTimePicker::make('publish_at')
                ->label('Publish at')
                ->timezone(config('app.timezone'))
                ->seconds(false)
                ->default(fn () => now())
                ->helperText('A time now or earlier publishes right away; a later time schedules it. Clear it to keep a draft.'),
            DateTimePicker::make('expires_at')
                ->label('Expires at (optional)')
                ->timezone(config('app.timezone'))
                ->seconds(false)
                ->rules([fn (Get $get) => self::expiryRule($get('publish_at'))]),
            Toggle::make('is_pinned')->label('Pin to top'),
            Toggle::make('send_email')->label('Also email members')
                ->helperText('Members who turned email notifications off still only get the bell item.'),
            Toggle::make('is_public')->label('Show on homepage'),
        ]);
    }

    /** Expiry must come after the publish time (or be in the future for a draft). */
    private static function expiryRule(mixed $publishAt): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($publishAt): void {
            if (blank($value)) {
                return;
            }

            $tz = config('app.timezone');
            $expires = Carbon::parse($value, $tz);
            $floor = filled($publishAt) ? Carbon::parse($publishAt, $tz) : now();

            if ($expires->lessThanOrEqualTo($floor)) {
                $fail('Expiry must be after the publish time.');
            }
        };
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('branch')->ordered())
            ->columns([
                TextColumn::make('title')->searchable()->limit(60),
                TextColumn::make('branch.name')->label('Branch')->default('All branches')->visible(fn () => self::isSuperAdmin()),
                TextColumn::make('status')
                    ->badge()
                    ->state(fn (Announcement $record) => $record->status())
                    ->formatStateUsing(fn (string $state) => ucfirst($state))
                    ->color(fn (string $state) => match ($state) {
                        Announcement::STATUS_LIVE => 'success',
                        Announcement::STATUS_SCHEDULED => 'info',
                        Announcement::STATUS_EXPIRED => 'gray',
                        default => 'warning',
                    }),
                IconColumn::make('is_pinned')->label('Pinned')->boolean(),
                TextColumn::make('publish_at')->label('Publishes')->dateTime('M j, Y g:i A')->placeholder('Draft')->sortable(),
                TextColumn::make('expires_at')->label('Expires')->dateTime('M j, Y g:i A')->placeholder('Never'),
            ])
            ->filters([
                SelectFilter::make('branch_id')
                    ->label('Branch')
                    ->options(fn () => ['all' => 'All branches'] + Branch::query()->orderBy('name')->pluck('name', 'id')->all())
                    ->query(fn (Builder $query, array $data) => match (true) {
                        blank($data['value'] ?? null) => $query,
                        $data['value'] === 'all' => $query->whereNull('announcements.branch_id'),
                        default => $query->where('announcements.branch_id', $data['value']),
                    })
                    ->visible(fn () => self::isSuperAdmin()),
                SelectFilter::make('status')
                    ->options([
                        Announcement::STATUS_DRAFT => 'Draft',
                        Announcement::STATUS_SCHEDULED => 'Scheduled',
                        Announcement::STATUS_LIVE => 'Live',
                        Announcement::STATUS_EXPIRED => 'Expired',
                    ])
                    ->query(fn (Builder $query, array $data) => filled($data['value'] ?? null) ? $query->withStatus($data['value']) : $query),
                TernaryFilter::make('is_pinned')->label('Pinned'),
            ])
            ->recordUrl(fn (Announcement $record) => self::getUrl('edit', ['record' => $record]))
            ->recordActions([
                EditAction::make()->iconButton()->tooltip('Edit'),
                DeleteAction::make()->iconButton(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAnnouncements::route('/'),
            'create' => CreateAnnouncement::route('/create'),
            'edit' => EditAnnouncement::route('/{record}/edit'),
        ];
    }
}
