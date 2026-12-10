<?php

namespace App\Filament\Resources\DutySwaps;

use App\Enums\SwapStatus;
use App\Exceptions\RosterRuleViolation;
use App\Filament\Resources\DutySwaps\Pages\ListDutySwaps;
use App\Filament\Support\EmptyText;
use App\Filament\Support\NameColumn;
use App\Filament\Support\StatusLook;
use App\Models\Branch;
use App\Models\DutySwap;
use App\Services\DutySwapService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class DutySwapResource extends Resource
{
    protected static ?string $model = DutySwap::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowsRightLeft;

    protected static string|UnitEnum|null $navigationGroup = 'Roster';

    protected static ?string $navigationLabel = 'Covers & swaps';

    protected static ?int $navigationSort = 3;

    protected static ?string $modelLabel = 'swap';

    /** Sentence case in titles and buttons ("Edit gear item", not "Edit Gear Item"), like the rest of the admin. */
    protected static bool $hasTitleCaseModelLabel = false;

    /** Rows are limited in the query so list and URL access are branch scoped. */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->visibleTo(auth()->user());
    }

    /** Claimed swaps still waiting for a decision. */
    public static function getNavigationBadge(): ?string
    {
        $count = DutySwap::query()
            ->visibleTo(auth()->user())
            ->live()
            ->where('status', SwapStatus::Claimed->value)
            ->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function isSuperAdmin(): bool
    {
        return (bool) auth()->user()?->hasRole('super-admin');
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function isLive(DutySwap $swap): bool
    {
        return in_array($swap->status, [SwapStatus::Open, SwapStatus::Claimed], true)
            && ! $swap->assignment->event->hasStarted();
    }

    private static function decide(DutySwap $record, string $method, string $success): void
    {
        try {
            app(DutySwapService::class)->{$method}($record, auth()->user());
        } catch (RosterRuleViolation $e) {
            Notification::make()->danger()->title($e->getMessage())->send();

            return;
        }

        Notification::make()->success()->title($success)->send();
    }

    private static function whenLabel(DutySwap $record): string
    {
        return $record->assignment->event->starts_at->timezone(config('app.timezone'))->format('D, M j · g:i A');
    }

    private static function peopleLabel(DutySwap $record): string
    {
        return $record->offeredBy->name.' → '.($record->claimedBy?->name ?? 'No one yet');
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['assignment.event', 'assignment.dutyRole', 'offeredBy', 'claimedBy', 'branch']))
            ->columns([
                NameColumn::make('event')
                    ->label('Event')
                    ->ringIcon(Heroicon::OutlinedArrowsRightLeft)
                    ->state(fn (DutySwap $record) => $record->assignment->event->name)
                    ->details(fn (DutySwap $record) => [
                        $record->assignment->dutyRole->name,
                        ['lg', self::whenLabel($record)],
                        ['md', self::peopleLabel($record)],
                        ['lg', self::isSuperAdmin() ? $record->branch?->name : null],
                        ['xl', $record->claimed_at ? __('terms.lists.offered', ['date' => $record->claimed_at->timezone(config('app.timezone'))->format('M j')]) : null, 'md'],
                    ]),
                TextColumn::make('when')
                    ->label('When')
                    ->state(fn (DutySwap $record) => self::whenLabel($record))
                    ->color('gray')
                    ->extraAttributes(['class' => 'cog-mono'])
                    ->visibleFrom('lg'),
                // Who asks → who covers, in one column.
                TextColumn::make('people')
                    ->label('Cover')
                    ->state(fn (DutySwap $record) => self::peopleLabel($record))
                    ->wrap()
                    ->visibleFrom('md'),
                StatusLook::pill(TextColumn::make('status'), fn (SwapStatus $state) => match ($state) {
                    SwapStatus::Claimed => StatusLook::NeedsYou,
                    SwapStatus::Approved => StatusLook::Good,
                    SwapStatus::Open => StatusLook::Waiting,
                    SwapStatus::Rejected => StatusLook::Problem,
                    SwapStatus::Cancelled => StatusLook::Off,
                })
                    ->formatStateUsing(fn (SwapStatus $state) => $state->label()),
                TextColumn::make('claimed_at')->label('Offered to cover')->dateTime('M j, Y g:i A')->placeholder('-')->color('gray')->extraAttributes(['class' => 'cog-mono'])->visibleFrom('xl'),
                TextColumn::make('branch.name')->label('Branch')->visible(fn () => self::isSuperAdmin())->visibleFrom('lg'),
            ])
            ->defaultSort(fn (Builder $query) => $query
                ->orderByRaw('duty_swaps.status = ? desc', [SwapStatus::Claimed->value])
                ->orderByDesc('duty_swaps.id'))
            ->filters([
                SelectFilter::make('status')
                    ->options(collect(SwapStatus::cases())->mapWithKeys(fn (SwapStatus $s) => [$s->value => $s->label()])->all())
                    ->default(SwapStatus::Claimed->value),
                SelectFilter::make('branch_id')
                    ->label('Branch')
                    ->options(fn () => Branch::query()->orderBy('name')->pluck('name', 'id'))
                    ->visible(fn () => self::isSuperAdmin()),
            ])
            ->emptyStateIcon(Heroicon::OutlinedArrowsRightLeft)
            ->emptyStateHeading(EmptyText::heading('No covers or swaps waiting'))
            ->emptyStateDescription(EmptyText::body('When a member asks for a cover and someone offers to take it, it shows here for your OK.'))
            ->emptyStateActions([
                Action::make('openBoard')
                    ->label('Open week board')
                    ->url(fn () => route('roster.board'))
                    ->color('primary')
                    ->button()
                    ->outlined(),
            ])
            ->filtersTriggerAction(fn (Action $action) => $action->button()->label('Filters'))
            ->recordActions([
                // One outline button per row (Approve, like the To do rows); Reject sits in the ⋮ menu. No filled buttons:
                // a list can hold many waiting covers, and a screen keeps at most one filled button.
                Action::make('approve')
                    ->label('Approve')
                    ->icon(null)
                    ->color('primary')
                    ->button()
                    ->outlined()
                    ->requiresConfirmation()
                    ->visible(fn (DutySwap $record) => $record->status === SwapStatus::Claimed
                        && self::isLive($record)
                        && app(DutySwapService::class)->canDecide(auth()->user(), $record))
                    ->action(fn (DutySwap $record) => self::decide($record, 'approve', 'Swap approved')),
                ActionGroup::make([
                    Action::make('reject')
                        ->label('Reject')
                        ->icon(Heroicon::OutlinedXMark)
                        ->color('danger')
                        ->requiresConfirmation()
                        ->visible(fn (DutySwap $record) => self::isLive($record)
                            && app(DutySwapService::class)->canDecide(auth()->user(), $record))
                        ->action(fn (DutySwap $record) => self::decide($record, 'reject', 'Swap rejected')),
                ])->tooltip('More actions'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDutySwaps::route('/'),
        ];
    }
}
