<?php

namespace App\Filament\Resources\JoinApplications;

use App\Actions\ApproveJoinApplication;
use App\Actions\RejectJoinApplication;
use App\Enums\HeardFrom;
use App\Exceptions\JoinApplicationReviewException;
use App\Filament\Resources\JoinApplications\Pages\ListJoinApplications;
use App\Filament\Resources\JoinApplications\Pages\ViewJoinApplication;
use App\Filament\Resources\Users\UserResource;
use App\Filament\Support\EmptyText;
use App\Filament\Support\NameColumn;
use App\Filament\Support\StatusLook;
use App\Models\Branch;
use App\Models\JoinApplication;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Enums\TextSize;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use WeakMap;

class JoinApplicationResource extends Resource
{
    protected static ?string $model = JoinApplication::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInboxArrowDown;

    protected static ?string $navigationLabel = 'Join applications';

    protected static ?string $modelLabel = 'join application';

    /** Sentence case in titles and buttons ("Edit gear item", not "Edit Gear Item"), like the rest of the admin. */
    protected static bool $hasTitleCaseModelLabel = false;

    protected static ?string $breadcrumb = 'Join applications';

    protected static ?string $recordTitleAttribute = 'full_name';

    protected static ?int $navigationSort = 3;

    /** Scoped in the query so list and view-by-URL are both branch limited (other branch = 404). */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->visibleTo(auth()->user())
            ->with('branch');
    }

    protected static bool $isGloballySearchable = false;

    protected static function isSuperAdmin(): bool
    {
        return (bool) auth()->user()?->hasRole('super-admin');
    }

    /** Applications come only from the public form and are never edited or deleted. Gate::before would pass super-admin, so these do not use the policy. */
    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    /** Live count (no cache), same scope as the list. */
    public static function getNavigationBadge(): ?string
    {
        if (auth()->user() === null) {
            return null;
        }

        $count = static::getEloquentQuery()->pending()->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): string|array|null
    {
        return 'warning';
    }

    public static function statusLook(?string $state): StatusLook
    {
        return match ($state) {
            JoinApplication::STATUS_APPROVED => StatusLook::Good,
            JoinApplication::STATUS_REJECTED => StatusLook::Problem,
            default => StatusLook::NeedsYou,
        };
    }

    // visible() is only UI; the service classes re-authorize server-side on every call.
    public static function approveAction(): Action
    {
        return Action::make('approve')
            ->label('Approve')
            ->icon(Heroicon::OutlinedCheckCircle)
            ->color('primary')
            ->requiresConfirmation()
            ->modalIcon(Heroicon::OutlinedUserPlus)
            ->modalIconColor('success')
            ->modalHeading(fn (JoinApplication $record) => "Approve {$record->full_name}?")
            ->modalDescription(fn (JoinApplication $record) => "This creates a member account for {$record->full_name} in {$record->branch?->name} and emails them a link to set their password. The link works for 3 days.")
            ->modalSubmitActionLabel('Approve and send email')
            ->visible(fn (JoinApplication $record) => $record->isPending() && (auth()->user()?->can('approve', $record) ?? false))
            ->action(function (JoinApplication $record) {
                self::review(
                    fn () => app(ApproveJoinApplication::class)->handle($record, auth()->user()),
                    "{$record->full_name} approved",
                    "A set-password email is on its way to {$record->email}.",
                    "Couldn't approve",
                );
            });
    }

    public static function rejectAction(): Action
    {
        return Action::make('reject')
            ->label('Reject')
            ->icon(Heroicon::OutlinedXCircle)
            ->color('danger')
            ->requiresConfirmation()
            ->modalIcon(Heroicon::OutlinedXCircle)
            ->modalIconColor('danger')
            ->modalHeading(fn (JoinApplication $record) => "Reject {$record->full_name}?")
            ->modalDescription("This can't be undone.")
            ->schema([
                Toggle::make('send_note')
                    ->label('Send a kind "not this time" email')
                    ->helperText('Thanks them, invites them to visit the booth and apply again later.')
                    ->default(true),
            ])
            ->modalSubmitActionLabel('Reject')
            ->visible(fn (JoinApplication $record) => $record->isPending() && (auth()->user()?->can('reject', $record) ?? false))
            ->action(function (JoinApplication $record, array $data) {
                self::review(
                    fn () => app(RejectJoinApplication::class)->handle($record, auth()->user(), (bool) ($data['send_note'] ?? false)),
                    "{$record->full_name}'s application was rejected",
                    null,
                    "Couldn't reject",
                );
            });
    }

    private static function review(callable $run, string $successTitle, ?string $body, string $failTitle): void
    {
        try {
            $run();
        } catch (JoinApplicationReviewException $e) {
            Notification::make()->danger()->title($failTitle)->body($e->getMessage())->send();

            return;
        } catch (AuthorizationException) {
            Notification::make()->danger()->title("You're not allowed to do this")->send();

            return;
        }

        Notification::make()->success()->title($successTitle)->body($body)->send();
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Group::make([
                    Section::make('Contact details')
                        ->description('How to reach the applicant.')
                        ->columns(2)
                        ->schema([
                            TextEntry::make('contact_number')
                                ->label('Contact number')
                                ->icon(Heroicon::OutlinedPhone)
                                ->copyable()
                                ->copyMessage('Number copied'),
                            TextEntry::make('email')
                                ->icon(Heroicon::OutlinedEnvelope)
                                ->copyable()
                                ->copyMessage('Email copied'),
                            TextEntry::make('facebook_url')
                                ->label('Facebook')
                                ->icon(Heroicon::OutlinedLink)
                                ->placeholder('Not provided')
                                ->url(
                                    fn (JoinApplication $record) => str_starts_with((string) $record->facebook_url, 'https://')
                                        ? $record->facebook_url
                                        : null,
                                    shouldOpenInNewTab: true,
                                )
                                ->extraAttributes(['rel' => 'noopener noreferrer nofollow']),
                            TextEntry::make('age')
                                ->icon(Heroicon::OutlinedCake)
                                ->visible(fn (JoinApplication $record) => $record->age !== null),
                        ]),
                    Section::make('Service interest')
                        ->description('Where they would like to serve and when.')
                        ->columns(2)
                        ->schema([
                            TextEntry::make('role_label')
                                ->label('Roles')
                                ->state(fn (JoinApplication $record) => $record->rolesLabel())
                                ->placeholder('Not provided'),
                            TextEntry::make('experience_label')
                                ->label('Experience')
                                ->state(fn (JoinApplication $record) => $record->experienceLabel())
                                ->placeholder('Not provided'),
                            TextEntry::make('services_label')
                                ->label('Available services')
                                ->state(fn (JoinApplication $record) => implode(', ', $record->availabilityLabels()))
                                ->placeholder('Not provided'),
                            TextEntry::make('visit_label')
                                ->label('Wants to visit first')
                                ->state(fn (JoinApplication $record) => $record->visitLabel())
                                ->placeholder('No visit asked'),
                            TextEntry::make('referrer.name')
                                ->label('Invited by')
                                ->placeholder('No one'),
                            TextEntry::make('heard_from_label')
                                ->label('Heard about us from')
                                ->state(fn (JoinApplication $record) => $record->heardFromLabel())
                                ->placeholder('Not given'),
                            TextEntry::make('message')
                                ->placeholder('No message')
                                ->columnSpanFull(),
                        ]),
                    Section::make('Application')
                        ->description('When they applied and agreed to be contacted.')
                        ->columns(2)
                        ->schema([
                            TextEntry::make('created_at')
                                ->label('Submitted')
                                ->dateTime('M j, Y g:i A')
                                ->extraAttributes(['class' => 'cog-mono'])
                                ->tooltip(fn (JoinApplication $record) => $record->created_at?->diffForHumans()),
                            TextEntry::make('consented_at')
                                ->label('Consent given')
                                ->dateTime('M j, Y g:i A')
                                ->extraAttributes(['class' => 'cog-mono']),
                        ]),
                    Section::make('Review')
                        ->description('What was decided, and by whom.')
                        ->columns(2)
                        ->schema([
                            StatusLook::pill(TextEntry::make('status'), fn (string $state) => self::statusLook($state))
                                ->formatStateUsing(fn (string $state) => Str::headline($state)),
                            TextEntry::make('waiting')
                                ->hiddenLabel()
                                ->color('gray')
                                ->state('Waiting for review')
                                ->visible(fn (JoinApplication $record) => $record->isPending()),
                            TextEntry::make('reviewer.name')
                                ->label('Reviewed by')
                                ->icon(Heroicon::OutlinedUser)
                                ->visible(fn (JoinApplication $record) => $record->reviewed_by !== null),
                            TextEntry::make('reviewed_at')
                                ->label('Reviewed at')
                                ->dateTime('M j, Y g:i A')
                                ->extraAttributes(['class' => 'cog-mono'])
                                ->visible(fn (JoinApplication $record) => $record->reviewed_at !== null),
                            TextEntry::make('member_account')
                                ->label('Member account')
                                ->icon(Heroicon::OutlinedUserCircle)
                                ->state(fn (JoinApplication $record) => $record->user?->name)
                                ->url(fn (JoinApplication $record) => $record->user && UserResource::canEdit($record->user)
                                    ? UserResource::getUrl('edit', ['record' => $record->user])
                                    : null)
                                ->visible(fn (JoinApplication $record) => $record->user_id !== null
                                    && $record->user !== null
                                    && (auth()->user()?->can('view', $record->user) ?? false)),
                        ]),
                ])->columnSpan(['default' => 3, 'lg' => 2]),
                self::applicantSummary(),
            ]);
    }

    /** Read-only side card on the view page: who this is at a glance. */
    protected static function applicantSummary(): Section
    {
        return Section::make('Applicant')
            ->columnSpan(['default' => 3, 'lg' => 1])
            ->schema([
                TextEntry::make('summary_name')
                    ->hiddenLabel()
                    ->weight(FontWeight::Bold)
                    ->size(TextSize::Large)
                    ->state(fn (JoinApplication $record) => $record->full_name),
                TextEntry::make('summary_email')
                    ->hiddenLabel()
                    ->color('gray')
                    ->icon(Heroicon::OutlinedEnvelope)
                    ->copyable()
                    ->state(fn (JoinApplication $record) => $record->email),
                StatusLook::pill(TextEntry::make('summary_status'), fn (string $state) => self::statusLook($state))
                    ->label('Status')
                    ->state(fn (JoinApplication $record) => $record->status)
                    ->formatStateUsing(fn (string $state) => Str::headline($state)),
                TextEntry::make('summary_branch')
                    ->label('Branch')
                    ->icon(Heroicon::OutlinedBuildingLibrary)
                    ->state(fn (JoinApplication $record) => $record->branch?->name ?? 'No branch'),
                TextEntry::make('summary_applied')
                    ->label('Applied')
                    ->state(fn (JoinApplication $record) => $record->created_at)
                    ->since()
                    ->dateTimeTooltip('M j, Y g:i A')
                    ->extraAttributes(['class' => 'cog-mono']),
            ]);
    }

    /** @var WeakMap<JoinApplication, bool>|null answers of emailHasAccount(), so a row asks the database once, not per column */
    private static ?WeakMap $accounts = null;

    /** True when a user already uses the applicant's email (admins should reject, not approve). */
    public static function emailHasAccount(JoinApplication $record): bool
    {
        if (! $record->isPending()) {
            return false;
        }

        self::$accounts ??= new WeakMap;

        return self::$accounts[$record] ??= User::query()->where('email', $record->email)->exists();
    }

    public static function table(Table $table): Table
    {
        return $table
            // A real table (not Split/Stack) so every column lines up under its header,
            // whatever actions a row has. Less important columns hide on small screens.
            ->columns([
                NameColumn::make('full_name')
                    ->label('Name')
                    ->person()
                    ->details(fn (JoinApplication $record) => [
                        $record->email,
                        ['lg', self::emailHasAccount($record) ? 'Account exists' : null],
                        ['lg', self::isSuperAdmin() ? $record->branch?->name : null],
                        ['xl', $record->rolesLabel()],
                        ['lg', $record->created_at?->diffForHumans()],
                    ])
                    ->searchable(['full_name', 'email'])
                    ->sortable(),
                StatusLook::pill(TextColumn::make('account_exists'), fn () => StatusLook::Late)
                    ->label('Account')
                    ->state(fn (JoinApplication $record) => self::emailHasAccount($record) ? 'Account exists' : null)
                    ->tooltip('This email already belongs to a user. Reject instead of approving.')
                    // Empty cell when no account exists: no row link to click.
                    ->disabledClick(fn (JoinApplication $record) => ! self::emailHasAccount($record))
                    ->visibleFrom('lg'),
                TextColumn::make('facebook_url')
                    ->label('Facebook')
                    ->formatStateUsing(fn () => 'Open profile')
                    ->icon(Heroicon::OutlinedLink)
                    ->url(fn (JoinApplication $record) => str_starts_with((string) $record->facebook_url, 'https://') ? $record->facebook_url : null, shouldOpenInNewTab: true)
                    ->placeholder('None')
                    ->visibleFrom('md'),
                TextColumn::make('branch.name')
                    ->label('Branch')
                    // Branch admins only see their own branch, so the column says nothing new for them.
                    ->visible(fn () => self::isSuperAdmin())
                    ->visibleFrom('lg'),
                TextColumn::make('role')
                    ->label('Roles')
                    ->formatStateUsing(fn (?string $state, JoinApplication $record) => $record->rolesLabel())
                    ->visibleFrom('xl'),
                StatusLook::pill(TextColumn::make('status'), fn (string $state) => self::statusLook($state))
                    ->label('Status')
                    ->formatStateUsing(fn (string $state) => Str::headline($state)),
                TextColumn::make('created_at')
                    ->label('Submitted')
                    ->since()
                    ->dateTimeTooltip('M j, Y g:i A')
                    ->color('gray')
                    ->extraAttributes(['class' => 'cog-mono'])
                    ->sortable()
                    ->visibleFrom('lg'),
            ])
            ->defaultSort('created_at', 'desc')
            ->searchPlaceholder('Search by name or email')
            ->emptyStateIcon(fn ($livewire) => match ($livewire->activeTab ?? null) {
                'pending' => Heroicon::OutlinedCheckCircle,
                'approved' => Heroicon::OutlinedUserPlus,
                default => Heroicon::OutlinedInboxArrowDown,
            })
            ->emptyStateHeading(EmptyText::heading(fn ($livewire) => match ($livewire->activeTab ?? null) {
                'pending' => 'No applications waiting',
                'approved' => 'No approved applications yet',
                'rejected' => 'No rejected applications',
                default => 'No applications yet',
            }))
            ->emptyStateDescription(EmptyText::body(fn ($livewire) => match ($livewire->activeTab ?? null) {
                'pending' => "You're all caught up. New applications from the join form show up here.",
                'approved' => 'Applicants you approve will show up here.',
                'rejected' => 'Applications you reject will show up here.',
                default => 'When someone fills in the join form, their application shows up here.',
            }))
            ->emptyStateActions([
                Action::make('openJoinForm')
                    ->label('Open the join form')
                    ->url(fn () => route('join.create'), shouldOpenInNewTab: true)
                    ->button()
                    ->outlined(),
            ])
            ->filters([
                SelectFilter::make('branch_id')
                    ->label('Branch')
                    ->options(fn () => Branch::query()->orderBy('name')->pluck('name', 'id'))
                    ->visible(fn () => self::isSuperAdmin()),
                SelectFilter::make('heard_from')
                    ->label('Heard about us from')
                    ->options(HeardFrom::options()),
            ])
            ->filtersTriggerAction(fn (Action $action) => $action->button()->label('Filters'))
            ->recordActions([
                // One outline button per row (like the admin home To do rows); approve / reject sit in the ⋮ menu.
                ViewAction::make()
                    ->label(fn (JoinApplication $record) => $record->isPending() ? 'Review' : 'Open')
                    ->icon(null)
                    ->color('primary')
                    ->button()
                    ->outlined(),
                ActionGroup::make([
                    self::approveAction(),
                    self::rejectAction(),
                ])->tooltip('More actions'),
            ])
            ->recordUrl(fn (JoinApplication $record) => static::getUrl('view', ['record' => $record]));
    }

    public static function getPages(): array
    {
        return [
            'index' => ListJoinApplications::route('/'),
            'view' => ViewJoinApplication::route('/{record}'),
        ];
    }
}
