<?php

namespace App\Filament\Resources\ProblemReports;

use App\Filament\Resources\ProblemReports\Pages\ListProblemReports;
use App\Filament\Resources\ProblemReports\Pages\ViewProblemReport;
use App\Models\Branch;
use App\Models\ProblemReport;
use App\Services\TicketFlow;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\ViewEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/**
 * "Report a problem" tickets for super-admin (ProblemReportPolicy): tabs per status, summary cards, replies, resolution and history.
 * Every change goes through App\Services\TicketFlow, so the member's My reports page and bell follow. Tickets are never deleted.
 */
class ProblemReportResource extends Resource
{
    protected static ?string $model = ProblemReport::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedExclamationCircle;

    protected static string|UnitEnum|null $navigationGroup = 'Setup';

    protected static ?string $navigationLabel = 'Problem reports';

    protected static ?string $modelLabel = 'problem report';

    protected static bool $hasTitleCaseModelLabel = false;

    protected static ?int $navigationSort = 6;

    /** Tickets that still need an admin (open, in progress, unresolved), counted live (only super-admin sees this menu item). */
    public static function getNavigationBadge(): ?string
    {
        if (auth()->user() === null) {
            return null;
        }

        $count = ProblemReport::query()->active()->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): string|array|null
    {
        return 'danger';
    }

    /** "Mark as resolved" with an optional resolution; on a resolved ticket it reopens it. Kept as the one quick action in the list. */
    public static function resolveAction(): Action
    {
        return Action::make('resolve')
            ->label(fn (ProblemReport $record) => $record->status === ProblemReport::RESOLVED ? 'Reopen' : 'Mark as resolved')
            ->color('primary')
            ->button()
            ->outlined()
            ->visible(fn (ProblemReport $record) => ! in_array($record->status, [ProblemReport::CLOSED, ProblemReport::ARCHIVED], true))
            ->modalHeading(fn (ProblemReport $record) => $record->status === ProblemReport::RESOLVED ? 'Reopen this report?' : 'Mark as resolved')
            ->modalDescription(fn (ProblemReport $record) => $record->status === ProblemReport::RESOLVED
                ? 'It goes back to Open. The member sees the change.'
                : 'The member sees it as resolved, with what you write here.')
            ->schema(fn (ProblemReport $record) => $record->status === ProblemReport::RESOLVED ? [] : [
                Textarea::make('resolution')->label('How it was fixed')->rows(4)->maxLength(2000)
                    ->default($record->resolution),
            ])
            ->action(function (ProblemReport $record, array $data): void {
                $to = $record->status === ProblemReport::RESOLVED ? ProblemReport::OPEN : ProblemReport::RESOLVED;
                app(TicketFlow::class)->move($record, $to, auth()->user(), $data['resolution'] ?? null);
                Notification::make()->title('Report '.$record->number().' is now '.ProblemReport::label($to).'.')->success()->send();
            });
    }

    /** One status move with an optional note. Visible only where that move makes sense. */
    public static function moveAction(string $name, string $to, string $label, array $from, string $color = 'gray', bool $noteRequired = false): Action
    {
        return Action::make($name)
            ->label($label)
            ->color($color)
            ->button()
            ->outlined()
            ->visible(fn (ProblemReport $record) => in_array($record->status, $from, true))
            ->modalHeading($label)
            ->modalDescription('The member sees the new status and your note.')
            ->schema([
                Textarea::make('note')->label($noteRequired ? 'Note for the member' : 'Note for the member (optional)')
                    ->rows(3)->maxLength(2000)->required($noteRequired),
            ])
            ->action(function (ProblemReport $record, array $data) use ($to): void {
                app(TicketFlow::class)->move($record, $to, auth()->user(), $data['note'] ?? null);
                Notification::make()->title('Report '.$record->number().' is now '.ProblemReport::label($to).'.')->success()->send();
            });
    }

    public static function replyAction(): Action
    {
        return Action::make('reply')
            ->label('Reply')
            ->color('primary')
            ->button()
            ->icon(Heroicon::OutlinedChatBubbleLeftRight)
            ->modalHeading('Reply to the member')
            ->modalDescription('They see your reply on My reports and get an alert.')
            ->schema([Textarea::make('body')->label('Your reply')->rows(4)->maxLength(2000)->required()])
            ->action(function (ProblemReport $record, array $data): void {
                app(TicketFlow::class)->reply($record, auth()->user(), $data['body']);
                Notification::make()->title('Reply sent.')->success()->send();
            });
    }

    /** @return array<int, Action> The buttons on a ticket's page, in the order an admin works through them. */
    public static function ticketActions(): array
    {
        $r = ProblemReport::class;

        return [
            self::replyAction(),
            self::moveAction('start', $r::IN_PROGRESS, 'Start working', [$r::OPEN, $r::UNRESOLVED], 'info'),
            self::resolveAction(),
            self::moveAction('unresolve', $r::UNRESOLVED, 'Mark as unresolved', [$r::OPEN, $r::IN_PROGRESS, $r::RESOLVED], 'danger', noteRequired: true),
            self::moveAction('reopen', $r::OPEN, 'Reopen', [$r::UNRESOLVED, $r::CLOSED, $r::ARCHIVED]),
            self::moveAction('close', $r::CLOSED, 'Close', [$r::OPEN, $r::IN_PROGRESS, $r::RESOLVED, $r::UNRESOLVED]),
            self::moveAction('archive', $r::ARCHIVED, 'Archive', [$r::RESOLVED, $r::UNRESOLVED, $r::CLOSED]),
        ];
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            TextEntry::make('status')->label('Status')->badge()
                ->formatStateUsing(fn (?string $state) => ProblemReport::label($state))
                ->color(fn (?string $state) => ProblemReport::color($state)),
            TextEntry::make('user.name')->label('From')->placeholder('Removed account'),
            TextEntry::make('user.branch.name')->label('Branch')->placeholder('No branch'),
            TextEntry::make('created_at')->label('Sent')->dateTime(),
            TextEntry::make('page_url')->label('Page')->placeholder('Not given'),
            TextEntry::make('message')->label('Message'),
            TextEntry::make('resolution')->label('How it was fixed')->placeholder('Not resolved yet'),
            TextEntry::make('resolved_at')->label('Resolved')->dateTime()->placeholder('Not yet'),
            ViewEntry::make('events')->label('Activity')->view('filament.ticket-timeline'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('user:id,name,branch_id'))
            ->poll('30s')
            ->columns([
                TextColumn::make('id')->label('#')->prefix('#')->sortable()->searchable()->visibleFrom('md'),
                TextColumn::make('message')->limit(70)->weight('bold')->searchable()
                    ->description(fn (ProblemReport $record) => $record->user?->name),
                TextColumn::make('user.name')->label('From')->searchable()->hidden(),
                TextColumn::make('page_url')->label('Page')->color('gray')->visibleFrom('lg'),
                TextColumn::make('created_at')->label('Sent')->since()->sortable()->visibleFrom('md'),
                TextColumn::make('updated_at')->label('Updated')->since()->sortable()->visibleFrom('lg'),
                TextColumn::make('status')->label('Status')->badge()
                    ->formatStateUsing(fn (?string $state) => ProblemReport::label($state))
                    ->color(fn (?string $state) => ProblemReport::color($state)),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('status')->label('Status')->multiple()
                    ->options(collect(ProblemReport::STATUSES)->mapWithKeys(fn ($s) => [$s => ProblemReport::label($s)])->all()),
                SelectFilter::make('branch')->label('Branch')
                    ->options(fn () => Branch::query()->orderBy('name')->pluck('name', 'id'))
                    ->query(fn (Builder $query, array $data) => filled($data['value'] ?? null)
                        ? $query->whereHas('user', fn (Builder $q) => $q->where('branch_id', $data['value']))
                        : $query),
                TernaryFilter::make('resolved_at')->label('Fixed')->nullable(),
            ])
            ->filtersTriggerAction(fn (Action $action) => $action->button()->label('Filters'))
            ->emptyStateHeading('No problem reports')
            ->emptyStateDescription('When a member or admin uses "Report a problem", it shows here.')
            ->recordActions([
                ViewAction::make()->label('Open')->icon(null)->button()->outlined(),
                self::resolveAction(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListProblemReports::route('/'),
            'view' => ViewProblemReport::route('/{record}'),
        ];
    }
}
