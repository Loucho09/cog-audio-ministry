<?php

namespace App\Filament\Resources\ThankYouNotes;

use App\Filament\Resources\ThankYouNotes\Pages\ListThankYouNotes;
use App\Filament\Support\EmptyText;
use App\Filament\Support\NameColumn;
use App\Filament\Support\StatusLook;
use App\Models\Branch;
use App\Models\ThankYouNote;
use App\Services\ThankYouNotes;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use UnitEnum;

/** Thank-you notes of the branch (App\Services\ThankYouNotes): read, hide and unhide. Nobody edits or writes someone else's words here. */
class ThankYouNoteResource extends Resource
{
    protected static ?string $model = ThankYouNote::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHeart;

    protected static string|UnitEnum|null $navigationGroup = 'Roster';

    protected static ?string $navigationLabel = 'Thank-you notes';

    protected static ?int $navigationSort = 4;

    protected static ?string $modelLabel = 'thank-you note';

    protected static bool $hasTitleCaseModelLabel = false;

    /** Rows are limited in the query so list and URL access are branch scoped. */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->visibleTo(auth()->user());
    }

    public static function canCreate(): bool
    {
        return false;
    }

    private static function isSuperAdmin(): bool
    {
        return (bool) auth()->user()?->hasRole('super-admin');
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['sender', 'recipient', 'event', 'branch', 'hiddenBy']))
            ->columns([
                NameColumn::make('recipient.name')
                    ->label('To')
                    ->ringIcon(Heroicon::OutlinedHeart)
                    ->details(fn (ThankYouNote $record) => [
                        'From '.$record->sender->name,
                        ['lg', $record->event?->name],
                        ['lg', self::isSuperAdmin() ? $record->branch?->name : null],
                    ]),
                TextColumn::make('body')->label('Note')->wrap(),
                TextColumn::make('event.name')->label('Service')->placeholder('-')->color('gray')->visibleFrom('lg'),
                StatusLook::pill(TextColumn::make('shown')->label('Shown')->state(fn (ThankYouNote $record) => $record->isHidden() ? 'hidden' : 'shown'),
                    fn (string $state) => $state === 'hidden' ? StatusLook::Off : StatusLook::Good)
                    ->formatStateUsing(fn (string $state, ThankYouNote $record) => $state === 'hidden' ? 'Hidden by '.($record->hiddenBy?->name ?? 'someone') : 'On the wall'),
                TextColumn::make('created_at')->label('Sent')->dateTime('M j, Y g:i A')->color('gray')->extraAttributes(['class' => 'cog-mono'])->visibleFrom('md'),
                TextColumn::make('branch.name')->label('Branch')->visible(fn () => self::isSuperAdmin())->visibleFrom('lg'),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                TernaryFilter::make('hidden_at')->label('Hidden')->nullable(),
                SelectFilter::make('branch_id')
                    ->label('Branch')
                    ->options(fn () => Branch::query()->orderBy('name')->pluck('name', 'id'))
                    ->visible(fn () => self::isSuperAdmin()),
            ])
            ->emptyStateIcon(Heroicon::OutlinedHeart)
            ->emptyStateHeading(EmptyText::heading('No thank-you notes yet'))
            ->emptyStateDescription(EmptyText::body('When members thank each other after a service, the notes show here.'))
            ->filtersTriggerAction(fn (Action $action) => $action->button()->label('Filters'))
            ->recordActions([
                Action::make('hide')
                    ->label('Hide')
                    ->icon(Heroicon::OutlinedEyeSlash)
                    ->color('gray')
                    ->requiresConfirmation()
                    ->modalDescription('The note no longer shows on the Thanks wall or the member home.')
                    ->visible(fn (ThankYouNote $record) => ! $record->isHidden() && Gate::allows('hide', $record))
                    ->action(function (ThankYouNote $record): void {
                        Gate::authorize('hide', $record);
                        app(ThankYouNotes::class)->hide($record, auth()->user());
                        Notification::make()->success()->title('Note hidden')->send();
                    }),
                Action::make('unhide')
                    ->label('Show again')
                    ->icon(Heroicon::OutlinedEye)
                    ->color('gray')
                    ->visible(fn (ThankYouNote $record) => $record->isHidden() && Gate::allows('unhide', $record))
                    ->action(function (ThankYouNote $record): void {
                        Gate::authorize('unhide', $record);
                        app(ThankYouNotes::class)->unhide($record);
                        Notification::make()->success()->title('Note shown again')->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListThankYouNotes::route('/'),
        ];
    }
}
