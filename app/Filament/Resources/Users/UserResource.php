<?php

namespace App\Filament\Resources\Users;

use App\Actions\AssignRole;
use App\Filament\Resources\JoinApplications\JoinApplicationResource;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Filament\Resources\Users\Schemas\RegularDutiesSection;
use App\Filament\Support\EmptyText;
use App\Filament\Support\NameColumn;
use App\Filament\Support\Ring;
use App\Filament\Support\StatusLook;
use App\Models\Branch;
use App\Models\JoinApplication;
use App\Models\ThankYouNote;
use App\Models\User;
use App\Notifications\WelcomeSetPassword;
use App\Services\AccountSecurity;
use App\Services\ServingHistory;
use App\Services\ThankYouNotes;
use App\Support\PhilippinePhone;
use App\Support\ProfilePhoto;
use App\Support\VolunteerPath;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Enums\TextSize;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;
use Throwable;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static ?string $navigationLabel = 'Members';

    protected static ?int $navigationSort = 4;

    protected static ?string $modelLabel = 'member';

    /** Sentence case in titles and buttons ("Edit gear item", not "Edit Gear Item"), like the rest of the admin. */
    protected static bool $hasTitleCaseModelLabel = false;

    /** Rows are limited in the query so list, edit and URL access are all branch scoped. */
    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with(['branch', 'roles']);
        $user = auth()->user();

        if (! $user?->hasAdminAccess()) {
            return $query->whereRaw('1 = 0');
        }

        if ($user->hasRole('super-admin')) {
            return $query;
        }

        return $query->where('branch_id', $user->branch_id);
    }

    public static function isSuperAdmin(): bool
    {
        return (bool) auth()->user()?->hasRole('super-admin');
    }

    /**
     * Super-admin only (UserPolicy::delete already returns false for everyone else;
     * this is a second guard). Refuses self and the last super-admin.
     */
    public static function deleteUser(User $record): bool
    {
        $actor = auth()->user();

        if (! $actor?->hasRole('super-admin') || $actor->is($record)) {
            return false;
        }

        // duty_assignments.user_id is restrict: duty history keeps the account.
        if ($record->dutyAssignments()->exists()) {
            return false;
        }

        return DB::transaction(function () use ($record): bool {
            $superAdmins = User::role('super-admin')->lockForUpdate()->get();

            if ($superAdmins->contains('id', $record->id) && $superAdmins->count() <= 1) {
                return false;
            }

            return (bool) $record->delete();
        });
    }

    /** Sends the set-password link and notifies the result. Never throws. */
    public static function sendSetPasswordLink(User $record): bool
    {
        try {
            // Welcome link: 3-day 'invites' broker, sent as our own queued notification
            // (the broker would send the normal reset email). Throttled like sendResetLink.
            $broker = Password::broker('invites');
            $user = $broker->getUser(['email' => $record->email]);

            if ($user === null) {
                $status = Password::INVALID_USER;
            } elseif ($broker->getRepository()->recentlyCreatedToken($user)) {
                $status = Password::RESET_THROTTLED;
            } else {
                $user->notify(new WelcomeSetPassword($broker->createToken($user)));
                $status = Password::RESET_LINK_SENT;
            }
        } catch (Throwable $e) {
            report($e);
            $status = null;
        }

        if ($status === Password::RESET_LINK_SENT) {
            Notification::make()->success()->title('Set-password email sent')->send();

            return true;
        }

        Notification::make()->warning()
            ->title($status === Password::RESET_THROTTLED
                ? 'Please wait a moment before sending another email'
                : 'The set-password email could not be sent')
            ->send();

        return false;
    }

    public static function resendAction(): Action
    {
        return Action::make('resendSetPassword')
            ->label('Resend set-password email')
            ->icon(Heroicon::OutlinedEnvelope)
            ->requiresConfirmation()
            ->visible(fn () => self::isSuperAdmin())
            ->action(function (User $record): void {
                if (! self::isSuperAdmin()) {
                    abort(403);
                }

                self::sendSetPasswordLink($record);
            });
    }

    /** Policy check plus the rule that nobody (super-admin included) may use it on themselves. */
    public static function canSetTemporaryPassword(?User $record): bool
    {
        $actor = auth()->user();

        return $actor !== null
            && $record !== null
            && ! $actor->is($record)
            && Gate::forUser($actor)->allows('setTemporaryPassword', $record);
    }

    public static function temporaryPasswordAction(): Action
    {
        return Action::make('setTemporaryPassword')
            ->label('Set temporary password')
            ->icon(Heroicon::OutlinedKey)
            ->modalHeading('Set temporary password')
            ->modalDescription('The user must choose a new password at their next login. Their current sessions are signed out.')
            ->schema([
                TextInput::make('password')
                    ->label('Temporary password')
                    ->password()
                    ->revealable()
                    ->required()
                    ->rule(PasswordRule::defaults())
                    ->autocomplete('new-password'),
            ])
            ->visible(fn (?User $record) => self::canSetTemporaryPassword($record))
            ->action(function (User $record, array $data): void {
                if (! self::canSetTemporaryPassword($record)) {
                    abort(403);
                }

                $record->forceFill([
                    'password' => $data['password'],
                    'must_change_password' => true,
                    // The admin vouches for the address; otherwise /dashboard (verified) would trap the user.
                    'email_verified_at' => $record->email_verified_at ?? now(),
                    'remember_token' => Str::random(60),
                ])->save();

                if (config('session.driver') === 'database') {
                    DB::table(config('session.table', 'sessions'))->where('user_id', $record->id)->delete();
                }

                Log::info('Temporary password set', ['actor_id' => auth()->id(), 'target_id' => $record->id]);

                Notification::make()->success()->title('Temporary password set')->send();
            });
    }

    /** Policy check (UserPolicy::clearRecoveryEmail): super-admin anyone, branch-admin own-branch members only. */
    public static function canClearRecoveryEmail(?User $record): bool
    {
        $actor = auth()->user();

        return $actor !== null && $record !== null
            && (filled($record->recovery_email) || filled($record->pending_recovery_email))
            && Gate::forUser($actor)->allows('clearRecoveryEmail', $record);
    }

    /** New volunteer path: tick the welcome talk or the shadowed service (App\Support\VolunteerPath). */
    public static function pathStepAction(string $step): Action
    {
        $column = $step === 'welcome' ? 'welcomed_at' : 'shadowed_at';

        return Action::make('pathStep'.ucfirst($step))
            ->label(__('roster.path.mark_'.$step))
            ->icon(Heroicon::OutlinedCheckCircle)
            ->requiresConfirmation()
            ->visible(fn (User $record) => $record->path_started_at !== null
                && $record->{$column} === null
                && Gate::allows('update', $record))
            ->action(function (User $record) use ($step): void {
                Gate::authorize('update', $record);
                VolunteerPath::mark($record, $step);
                Notification::make()->success()->title(__('roster.path.marked'))->send();
            });
    }

    /** "Clear recovery email" (brain/Features/recovery-email.md). AccountSecurity::clear re-checks the policy and logs it. */
    public static function clearRecoveryEmailAction(): Action
    {
        return Action::make('clearRecoveryEmail')
            ->label(__('security.admin.clear'))
            ->icon(Heroicon::OutlinedEnvelope)
            ->color('danger')
            ->requiresConfirmation()
            ->modalHeading(__('security.admin.clear_heading'))
            ->modalDescription(__('security.admin.clear_body'))
            ->modalSubmitActionLabel(__('security.admin.clear_confirm'))
            ->visible(fn (?User $record) => self::canClearRecoveryEmail($record))
            ->action(function (User $record): void {
                app(AccountSecurity::class)->clear($record, auth()->user());

                Notification::make()->success()->title(__('security.admin.cleared'))->send();
            });
    }

    /** "Say thanks": a thank-you note from the admin to a member of their branch (App\Services\ThankYouNotes, in their Alerts only). */
    public static function sayThanksAction(): Action
    {
        return Action::make('sayThanks')
            ->label(__('thanks.say_thanks'))
            ->icon(Heroicon::OutlinedHeart)
            ->modalHeading(fn (User $record) => __('thanks.say_thanks_to', ['name' => $record->name]))
            ->modalDescription(fn (User $record) => __('thanks.form_lead', ['name' => $record->name]))
            ->modalSubmitActionLabel(__('thanks.send'))
            ->schema([
                Textarea::make('body')
                    ->label(__('thanks.body_label'))
                    ->required()
                    ->maxLength(ThankYouNote::MAX_LENGTH)
                    ->rows(4),
            ])
            ->visible(fn (?User $record) => $record !== null && Gate::allows('create', [ThankYouNote::class, $record]))
            ->action(function (User $record, array $data): void {
                Gate::authorize('create', [ThankYouNote::class, $record]);

                try {
                    app(ThankYouNotes::class)->send(auth()->user(), $record, (string) $data['body']);
                } catch (ValidationException $e) {
                    Notification::make()->danger()->title(collect($e->errors())->flatten()->first())->send();

                    return;
                }

                Notification::make()->success()->title(__('thanks.sent', ['name' => $record->name]))->send();
            });
    }

    /**
     * Maps AssignRole's validation errors onto the Filament form fields.
     */
    public static function formErrors(ValidationException $e): ValidationException
    {
        return ValidationException::withMessages(
            collect($e->errors())->mapWithKeys(fn ($m, $k) => ["data.$k" => $m])->all()
        );
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Group::make([
                    Section::make('Profile')
                        ->extraAttributes(['data-member-section' => 'profile'])
                        ->description('Their name and the email they sign in with.')
                        ->icon(Heroicon::OutlinedIdentification)
                        ->columns(2)
                        ->schema([
                            TextInput::make('name')
                                ->required()
                                ->maxLength(255)
                                ->prefixIcon(Heroicon::OutlinedUser),
                            TextInput::make('email')
                                ->email()
                                ->required()
                                ->maxLength(255)
                                ->unique(ignoreRecord: true)
                                // A recovery email (anyone's) cannot become a sign-in email.
                                ->rule(fn (?User $record) => function (string $attribute, mixed $value, \Closure $fail) use ($record): void {
                                    $changed = $record === null || mb_strtolower((string) $value) !== mb_strtolower($record->email);
                                    if ($changed && is_string($value) && app(AccountSecurity::class)->emailIsTaken($value, $record)) {
                                        $fail(__('security.email_change.taken'));
                                    }
                                })
                                ->prefixIcon(Heroicon::OutlinedEnvelope)
                                ->helperText(fn () => self::isSuperAdmin() ? null : 'Only the super-admin can change an email.')
                                ->disabled(fn () => ! self::isSuperAdmin()),
                        ]),
                    Section::make('Access')
                        ->extraAttributes(['data-member-section' => 'access'])
                        ->description(fn (?User $record) => 'The branch and role decide what this person can see and manage.'
                            .($record?->regularDuties()->exists() ? ' '.__('roster.regulars.removal_hint') : ''))
                        ->icon(Heroicon::OutlinedShieldCheck)
                        ->columns(2)
                        ->visible(fn () => self::isSuperAdmin())
                        ->schema([
                            Select::make('branch_id')
                                ->label('Branch')
                                ->options(fn () => Branch::query()->orderBy('name')->pluck('name', 'id'))
                                ->searchable()
                                ->placeholder('No branch')
                                ->prefixIcon(Heroicon::OutlinedBuildingLibrary)
                                ->helperText('Required for branch-admin.')
                                ->rules(['nullable', 'exists:branches,id'])
                                ->disabled(fn (?User $record) => $record !== null && $record->is(auth()->user()))
                                ->visible(fn () => self::isSuperAdmin()),
                            Select::make('role')
                                ->options(array_combine(AssignRole::ROLES, AssignRole::ROLES))
                                ->required()
                                ->default('member')
                                ->disabled(fn (?User $record) => $record !== null && $record->is(auth()->user()))
                                ->prefixIcon(Heroicon::OutlinedKey)
                                ->afterStateHydrated(function (Select $component, ?User $record): void {
                                    if ($record) {
                                        $component->state($record->getRoleNames()->first() ?? 'member');
                                    }
                                })
                                ->visible(fn () => self::isSuperAdmin()),
                        ]),
                    RegularDutiesSection::make(),
                    Section::make('Password')
                        ->extraAttributes(['data-member-section' => 'password'])
                        ->description('How this person gets their first password.')
                        ->icon(Heroicon::OutlinedLockClosed)
                        ->visible(fn (string $operation) => $operation === 'create' && self::isSuperAdmin())
                        ->schema([
                            Radio::make('password_mode')
                                ->hiddenLabel()
                                ->options([
                                    'email' => 'Send set-password email',
                                    'temporary' => 'Set a temporary password',
                                ])
                                ->descriptions([
                                    'email' => 'They get a link to choose their own password (valid 3 days).',
                                    'temporary' => 'You share it with them; they must change it at first login.',
                                ])
                                ->default('email')
                                ->live()
                                ->visible(fn (string $operation) => $operation === 'create' && self::isSuperAdmin()),
                            TextInput::make('password')
                                ->label('Temporary password')
                                ->password()
                                ->revealable()
                                ->autocomplete('new-password')
                                ->required(fn (Get $get) => $get('password_mode') === 'temporary')
                                ->rule(PasswordRule::defaults())
                                ->visible(fn (Get $get, string $operation) => $operation === 'create'
                                    && self::isSuperAdmin()
                                    && $get('password_mode') === 'temporary'),
                        ]),
                ])->columnSpan(fn (string $operation) => $operation === 'edit' ? ['default' => 3, 'lg' => 2] : 'full'),
                self::accountSummary(),
            ]);
    }

    /** Read-only side card on the edit page: who this is at a glance. */
    protected static function accountSummary(): Section
    {
        return Section::make('Account')
            ->icon(Heroicon::OutlinedUserCircle)
            ->visible(fn (string $operation) => $operation === 'edit')
            ->columnSpan(['default' => 3, 'lg' => 1])
            ->columns(2)
            ->schema([
                TextEntry::make('avatar')
                    ->columnSpanFull()
                    ->hiddenLabel()
                    ->state(fn (User $record) => new HtmlString(Ring::person($record->name))),
                TextEntry::make('summary_name')
                    ->columnSpanFull()
                    ->hiddenLabel()
                    ->weight(FontWeight::Bold)
                    ->size(TextSize::Large)
                    ->state(fn (User $record) => $record->name),
                TextEntry::make('summary_email')
                    ->columnSpanFull()
                    ->hiddenLabel()
                    ->color('gray')
                    ->icon(Heroicon::OutlinedEnvelope)
                    ->copyable()
                    ->state(fn (User $record) => $record->email),
                // Contact number (brain/Features/member-phone.md): view only; only the account owner edits it in /settings.
                TextEntry::make('summary_phone')
                    ->label(__('settings.contact.heading'))
                    ->columnSpanFull()
                    ->icon(Heroicon::OutlinedPhone)
                    ->state(fn (User $record) => filled($record->phone) ? PhilippinePhone::format($record->phone) : null)
                    ->placeholder(__('settings.contact.none'))
                    ->copyable()
                    ->copyableState(fn (User $record) => $record->phone),
                TextEntry::make('summary_facebook')
                    ->label(__('settings.facebook.heading'))
                    ->columnSpanFull()
                    ->icon(Heroicon::OutlinedLink)
                    ->state(fn (User $record) => filled($record->facebook_url) ? __('settings.facebook.open') : null)
                    ->url(fn (User $record) => str_starts_with((string) $record->facebook_url, 'https://') ? $record->facebook_url : null, shouldOpenInNewTab: true)
                    ->placeholder(__('settings.facebook.none')),
                TextEntry::make('summary_invited')
                    ->label('Friends invited')
                    ->state(fn (User $record) => JoinApplication::query()->where('referred_by_user_id', $record->id)->count()),
                TextEntry::make('summary_role')
                    ->label('Role')
                    ->state(fn (User $record) => self::roleLabel($record->getRoleNames()->first() ?? 'no role')),
                TextEntry::make('summary_branch')
                    ->label('Branch')
                    ->icon(Heroicon::OutlinedBuildingLibrary)
                    ->state(fn (User $record) => $record->branch?->name ?? 'No branch'),
                TextEntry::make('summary_status')
                    ->label('Status')
                    ->columnSpanFull()
                    ->badge()
                    ->state(fn (User $record) => self::statusOf($record))
                    ->color(fn (string $state) => self::statusLook($state)->color())
                    ->icon(fn (string $state) => self::statusLook($state)->icon()),
                TextEntry::make('summary_joined')
                    ->label('Member since')
                    ->state(fn (User $record) => $record->created_at)
                    ->date('M j, Y')
                    ->tooltip(fn (User $record) => $record->created_at?->diffForHumans()),
                TextEntry::make('summary_updated')
                    ->label('Last updated')
                    ->state(fn (User $record) => $record->updated_at)
                    ->since(),
            ]);
    }

    public static function statusOf(User $record): string
    {
        return match (true) {
            $record->must_change_password => 'Must change password',
            $record->email_verified_at === null => 'Not activated yet',
            default => 'Active',
        };
    }

    public static function statusLook(string $status): StatusLook
    {
        return match ($status) {
            'Active' => StatusLook::Good,
            'Must change password' => StatusLook::NeedsYou,
            default => StatusLook::Waiting,
        };
    }

    public static function roleLabel(string $role): string
    {
        return Str::headline($role);
    }

    private static function recoveryLabel(User $record): string
    {
        return $record->hasVerifiedRecoveryEmail() ? __('security.admin.verified') : __('security.admin.missing');
    }

    /** Shown instead of "New member" to admins who can't add members directly: new members come from approved applications. */
    public static function reviewApplicationsAction(): Action
    {
        return Action::make('reviewApplications')
            ->label('Review join applications')
            ->url(fn () => JoinApplicationResource::getUrl())
            ->visible(fn () => ! static::canCreate() && JoinApplicationResource::canViewAny());
    }

    /** "New volunteer: 1 of 3 steps" while a member is on the path; nothing otherwise. */
    public static function pathLabel(User $record): ?string
    {
        $done = VolunteerPath::doneCount($record);

        return $done === null || $done === count(VolunteerPath::STEPS) ? null : __('roster.path.progress', ['done' => $done]);
    }

    public static function table(Table $table): Table
    {
        return $table
            // Served count as one subquery on the already branch-scoped query (App\Services\ServingHistory).
            ->modifyQueryUsing(fn (Builder $query) => ServingHistory::withServedCount($query))
            // A real table (not Split/Stack) so every column lines up under its header,
            // whatever actions a row has. Less important columns hide on small screens.
            ->columns([
                // The ring has the member's photo (initials when there is none), so there is no photo column and no empty space for one on phones.
                NameColumn::make('name')
                    ->label('Name')
                    ->person()
                    ->photo(fn (User $record) => ProfilePhoto::url($record))
                    ->details(fn (User $record) => [
                        $record->email,
                        ['lg', $record->roles->map(fn ($role) => self::roleLabel($role->name))->implode(', ') ?: 'No role'],
                        ['lg', self::isSuperAdmin() ? ($record->branch?->name ?? 'No branch') : null],
                        ['lg', __('security.admin.column').': '.self::recoveryLabel($record), 'md'],
                        ['xl', PhilippinePhone::format($record->phone), 'md'],
                        ['xl', __('terms.lists.joined', ['when' => $record->created_at?->diffForHumans()]), 'lg'],
                        ['lg', self::pathLabel($record)],
                    ])
                    ->searchable(['name', 'email'])
                    ->sortable(),
                TextColumn::make('roles.name')
                    ->label('Role')
                    // Plain words: a role is not a status, so it gets no pill.
                    ->formatStateUsing(fn (string $state) => self::roleLabel($state))
                    ->placeholder('No role')
                    ->visibleFrom('lg'),
                TextColumn::make('branch.name')
                    ->label('Branch')
                    ->placeholder('No branch')
                    ->sortable()
                    // Branch staff only ever see their own branch, so the column says nothing new.
                    ->visible(fn () => self::isSuperAdmin())
                    ->visibleFrom('lg'),
                StatusLook::pill(TextColumn::make('status'), fn (string $state) => self::statusLook($state))
                    ->label('Status')
                    ->state(fn (User $record) => self::statusOf($record)),
                StatusLook::pill(TextColumn::make('recovery_email_status'), fn ($state, User $record) => $record->hasVerifiedRecoveryEmail() ? StatusLook::Good : StatusLook::NeedsYou)
                    ->label(__('security.admin.column'))
                    ->state(fn (User $record) => self::recoveryLabel($record))
                    ->visibleFrom('lg'),
                TextColumn::make('served_count')
                    ->label('Served')
                    ->tooltip('Services served: accepted duties of services that already ended')
                    ->numeric()
                    ->extraAttributes(['class' => 'cog-mono'])
                    ->sortable()
                    ->visibleFrom('lg'),
                TextColumn::make('phone')
                    ->label(__('settings.contact.heading'))
                    ->formatStateUsing(fn (?string $state) => PhilippinePhone::format($state))
                    ->placeholder('—')
                    ->copyable()
                    ->copyableState(fn (User $record) => $record->phone)
                    ->extraAttributes(['class' => 'cog-mono'])
                    ->toggleable()
                    ->visibleFrom('xl'),
                TextColumn::make('created_at')
                    ->label('Joined')
                    ->since()
                    ->dateTimeTooltip('M j, Y g:i A')
                    ->color('gray')
                    ->extraAttributes(['class' => 'cog-mono'])
                    ->sortable()
                    ->visibleFrom('xl'),
            ])
            ->defaultSort('name')
            ->searchPlaceholder('Search name or email')
            ->paginated([10, 25, 50, 100])
            ->defaultPaginationPageOption(25)
            ->emptyStateIcon(Heroicon::OutlinedUsers)
            ->emptyStateHeading(EmptyText::heading('No members yet'))
            ->emptyStateDescription(EmptyText::body('Approve a join application or add a member, and they show up here.'))
            ->emptyStateActions([
                CreateAction::make()
                    ->label('Add a member')
                    ->icon(null)
                    ->button(),
                self::reviewApplicationsAction()->outlined(),
            ])
            ->filters([
                SelectFilter::make('branch_id')
                    ->label('Branch')
                    ->options(fn () => Branch::query()->orderBy('name')->pluck('name', 'id'))
                    ->visible(fn () => self::isSuperAdmin()),
                SelectFilter::make('role')
                    ->options(array_combine(AssignRole::ROLES, AssignRole::ROLES))
                    ->query(fn (Builder $query, array $data) => filled($data['value'] ?? null)
                        ? $query->whereHas('roles', fn (Builder $q) => $q->where('name', $data['value']))
                        : $query),
                Filter::make('new_volunteers')
                    ->label(__('roster.path.filter'))
                    ->toggle()
                    ->query(fn (Builder $query) => VolunteerPath::inProgress($query)),
                Filter::make('missing_recovery_email')
                    ->label(__('security.admin.filter_missing'))
                    ->toggle()
                    ->query(fn (Builder $query) => $query->where(fn (Builder $q) => $q
                        ->whereNull('recovery_email')->orWhereNull('recovery_email_verified_at'))),
            ])
            ->filtersTriggerAction(fn (Action $action) => $action->button()->label('Filters'))
            ->recordActions([
                // One outline button per row (like the admin home To do rows); the rest sit in the ⋮ menu.
                EditAction::make()
                    ->label('Open')
                    ->icon(null)
                    ->color('primary')
                    ->button()
                    ->outlined(),
                ActionGroup::make([
                    self::temporaryPasswordAction(),
                    self::resendAction(),
                    self::clearRecoveryEmailAction(),
                    self::pathStepAction('welcome'),
                    self::pathStepAction('shadow'),
                    self::sayThanksAction(),
                ])->tooltip('More actions'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->authorizeIndividualRecords('delete')
                        ->visible(fn () => self::isSuperAdmin())
                        ->using(function (Collection $records, DeleteBulkAction $action): void {
                            // Self and the last super-admin are skipped and reported as failures.
                            foreach ($records as $record) {
                                if (! self::deleteUser($record)) {
                                    $action->reportBulkProcessingFailure();
                                }
                            }
                        }),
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
            'index' => ListUsers::route('/'),
            'create' => CreateUser::route('/create'),
            'edit' => EditUser::route('/{record}/edit'),
        ];
    }
}
