<?php

namespace App\Filament\Resources\Announcements;

use App\Filament\Resources\Announcements\Pages\CreateAnnouncement;
use App\Filament\Resources\Announcements\Pages\EditAnnouncement;
use App\Filament\Resources\Announcements\Pages\ListAnnouncements;
use App\Filament\Support\EmptyText;
use App\Filament\Support\NameColumn;
use App\Filament\Support\StatusLook;
use App\Models\Announcement;
use App\Models\Branch;
use App\Models\User;
use App\Services\AnnouncementPins;
use App\Support\AnnouncementHtml;
use App\Support\PhotoDisk;
use BackedEnum;
use Carbon\Carbon;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\RichEditor\RichContentRenderer;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class AnnouncementResource extends Resource
{
    protected static ?string $model = Announcement::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMegaphone;

    protected static ?string $navigationLabel = 'Announcements';

    protected static ?int $navigationSort = 5;

    protected static ?string $modelLabel = 'announcement';

    /** Sentence case in titles and buttons ("Edit gear item", not "Edit Gear Item"), like the rest of the admin. */
    protected static bool $hasTitleCaseModelLabel = false;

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

    /** The branch a post will be saved into: the picked one for the super-admin, otherwise the admin's own. */
    public static function targetBranchId(mixed $selected): ?int
    {
        $id = self::isSuperAdmin() ? $selected : auth()->user()?->branch_id;

        return filled($id) ? (int) $id : null;
    }

    /**
     * "Only for this member" choices: accounts with the member role in the post's branch (none for an all-branches post).
     *
     * @return array<int, string>
     */
    public static function recipientOptions(mixed $branchId): array
    {
        if (blank($branchId)) {
            return [];
        }

        return User::query()
            ->where('branch_id', $branchId)
            ->whereHas('roles', fn ($q) => $q->where('name', 'member'))
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();
    }

    /**
     * The select's choices: own-branch members, plus the saved recipient on edit (even if they moved branch or lost the member role).
     *
     * @return array<int, string>
     */
    public static function recipientChoices(mixed $selectedBranch, ?Announcement $record): array
    {
        $choices = self::recipientOptions(self::targetBranchId($selectedBranch));

        if ($record?->recipient !== null) {
            $choices[$record->recipient->id] = $record->recipient->name;
        }

        return $choices;
    }

    /**
     * Sets (or clears) the private-message recipient on the server; never mass-assigned from the form.
     * A member outside the admin's own branch is a 403 (AnnouncementPolicy::messageMember); a member who is not
     * in the post's branch (super-admin picked another branch) is a validation error. A private post is never public.
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public static function applyRecipient(Announcement $announcement, mixed $recipientId): Announcement
    {
        $current = $announcement->exists ? $announcement->getOriginal('recipient_id') : null;
        $wanted = blank($recipientId) ? null : (int) $recipientId;

        // Unchanged on edit: keep it as saved, even if the member has since moved branch or lost the member role.
        if ($announcement->exists && $wanted === ($current === null ? null : (int) $current)) {
            return $announcement;
        }

        // Once members were told, the audience is fixed: a sent post cannot become private, public, or go to someone else.
        if ($announcement->exists && $announcement->notified_at !== null) {
            throw ValidationException::withMessages(['data.recipient_id' => __('terms.admin_form.recipient_locked')]);
        }

        if ($wanted === null) {
            return $announcement->forceFill(['recipient_id' => null]);
        }

        $member = User::query()->find($recipientId);

        Gate::authorize('messageMember', [Announcement::class, $member]);

        $inBranch = $member !== null
            && $announcement->branch_id !== null
            && (int) $member->branch_id === (int) $announcement->branch_id
            && $member->hasRole('member');

        if (! $inBranch) {
            throw ValidationException::withMessages(['data.recipient_id' => __('terms.admin_form.recipient_branch')]);
        }

        return $announcement->forceFill(['recipient_id' => $member->id, 'is_public' => false]);
    }

    /**
     * Turns the plain "what do you want to do" choice into publish_at (the only column that matters):
     * Post now = now (a post that is already live keeps its time), Schedule = the picked time, Save draft = null.
     * The UI-only `when` key is removed. Notifications stay in the Create/Edit pages and key off status().
     */
    public static function applyWhen(array $data, ?Announcement $record = null): array
    {
        $when = $data['when'] ?? ($record?->publish_at === null ? 'draft' : 'now');
        unset($data['when']);

        $data['publish_at'] = match ($when) {
            'later' => $data['publish_at'] ?? null,
            'draft' => null,
            default => $record?->publish_at !== null && $record->publish_at->lte(now()) ? $record->publish_at : now(),
        };

        return $data;
    }

    /** Would this post be live right after saving? Reuses applyWhen so the answer matches what gets stored. */
    public static function wouldBeLive(array $state, ?Announcement $record = null): bool
    {
        $publishAt = self::applyWhen(['when' => $state['when'] ?? null, 'publish_at' => self::safeDate($state['publish_at'] ?? null)], $record)['publish_at'];
        $expiresAt = self::safeDate($state['expires_at'] ?? null);

        return $publishAt !== null && $publishAt->lte(now()) && ($expiresAt === null || $expiresAt->gt(now()));
    }

    /** Fails up front (nothing saved) when the pin toggle is on but the post would not be live. */
    private static function pinRule(Get $get, ?Announcement $record): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($get, $record): void {
            $state = ['when' => $get('when'), 'publish_at' => $get('publish_at'), 'expires_at' => $get('expires_at')];

            // An already pinned post keeps its pin on unrelated edits (expired pins just stop showing).
            if ($value && ! $record?->is_pinned && ! self::wouldBeLive($state, $record)) {
                $fail(__('terms.admin_form.pin_live_only'));
            }
        };
    }

    private static function whenFromRecord(?Announcement $record): string
    {
        return match ($record?->status()) {
            Announcement::STATUS_DRAFT => 'draft',
            Announcement::STATUS_SCHEDULED => 'later',
            default => 'now',
        };
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('branch_id')
                ->label('Branch')
                ->options(fn () => Branch::query()->orderBy('name')->pluck('name', 'id'))
                ->placeholder('All branches')
                ->helperText(__('terms.admin_form.branch_hint'))
                ->searchable()
                ->live()
                ->visible(fn () => self::isSuperAdmin()),
            // Private message: saved by the Create/Edit pages through applyRecipient (not mass-assigned).
            Select::make('recipient_id')
                ->label(__('terms.admin_form.recipient'))
                ->placeholder(__('terms.admin_form.recipient_placeholder'))
                ->helperText(fn (Get $get, ?Announcement $record) => match (true) {
                    $record?->notified_at !== null => __('terms.admin_form.recipient_locked'),
                    self::targetBranchId($get('branch_id')) === null => __('terms.admin_form.recipient_pick_branch'),
                    default => __('terms.admin_form.recipient_hint'),
                })
                // The saved recipient always stays a choice on edit, even if they moved branch or lost the member role.
                ->options(fn (Get $get, ?Announcement $record) => self::recipientChoices($get('branch_id'), $record))
                ->in(fn (Get $get, ?Announcement $record) => array_keys(self::recipientChoices($get('branch_id'), $record)))
                // Labels come only from the branch-scoped choices, so a typed-in id never reveals another branch's name.
                ->getOptionLabelUsing(fn ($value, Get $get, ?Announcement $record) => blank($value) || ! is_numeric($value)
                    ? null
                    : (self::recipientChoices($get('branch_id'), $record)[(int) $value] ?? null))
                ->disabled(fn (Get $get, ?Announcement $record) => $record?->notified_at !== null || self::targetBranchId($get('branch_id')) === null)
                ->searchable()
                ->live()
                ->dehydrated(false),
            TextInput::make('title')->required()->maxLength(120)->live(debounce: 400),
            // The formatted message. Saved cleaned (AnnouncementHtml::clean) in body_html, with its plain text in body for emails,
            // phone pushes, excerpts and the homepage (splitBody). Images go to the photo disk like gallery photos.
            RichEditor::make('body')
                ->label('Message')
                ->required()
                ->toolbarButtons([
                    ['bold', 'italic', 'underline'],
                    ['h2', 'h3', 'lead', 'small'],
                    ['textColor', 'highlight'],
                    ['alignStart', 'alignCenter', 'alignEnd', 'alignJustify'],
                    ['bulletList', 'orderedList', 'link'],
                    ['attachFiles'],
                    ['undo', 'redo'],
                ])
                ->resizableImages()
                ->fileAttachmentsDisk(PhotoDisk::name())
                ->fileAttachmentsDirectory('announcements')
                ->fileAttachmentsAcceptedFileTypes(['image/jpeg', 'image/png', 'image/webp', 'image/gif'])
                ->fileAttachmentsMaxSize(4096)
                // No per-file visibility: the photo disk may be a bucket that refuses it (see PhotoDisk).
                ->saveUploadedFileAttachmentUsing(fn ($file) => PhotoDisk::get()->putFile('announcements', $file))
                ->getFileAttachmentUrlUsing(fn ($file) => is_string($file) && $file !== '' ? Storage::disk(PhotoDisk::name())->url($file) : null)
                ->live(debounce: 500)
                ->rules([fn () => self::bodyRule()])
                ->helperText(__('terms.admin_form.rich_hint')),
            View::make('filament.announcement-preview')
                ->viewData(fn (Get $get): array => [
                    'title' => (string) $get('title'),
                    'html' => self::previewHtml($get('body')),
                    'pinned' => (bool) $get('is_pinned'),
                    'private' => filled($get('recipient_id')),
                    'branch' => self::previewBranch($get('branch_id')),
                    'when' => $get('when') ?? 'now',
                    'at' => self::safeDate($get('publish_at')),
                ])
                ->columnSpanFull(),
            Radio::make('when')
                ->label(__('terms.admin_form.when'))
                ->options([
                    'now' => __('terms.admin_form.when_now'),
                    'later' => __('terms.admin_form.when_later'),
                    'draft' => __('terms.admin_form.when_draft'),
                ])
                ->descriptions([
                    'now' => __('terms.admin_form.when_now_hint'),
                    'later' => __('terms.admin_form.when_later_hint'),
                    'draft' => __('terms.admin_form.when_draft_hint'),
                ])
                ->default('now')
                ->afterStateHydrated(fn (Radio $component, ?Announcement $record) => $record ? $component->state(self::whenFromRecord($record)) : null)
                ->required()
                ->live(),
            DateTimePicker::make('publish_at')
                ->label(__('terms.admin_form.schedule_at'))
                ->seconds(false)
                ->live()
                ->helperText(__('terms.admin_form.schedule_at_hint'))
                ->visible(fn (Get $get) => $get('when') === 'later')
                ->required(fn (Get $get) => $get('when') === 'later')
                ->rules([fn (Get $get) => self::futureRule($get('when'))]),
            DateTimePicker::make('expires_at')
                ->label(__('terms.admin_form.expires'))
                ->seconds(false)
                ->helperText(__('terms.admin_form.expires_hint'))
                ->rules([fn (Get $get) => self::expiryRule($get('when') === 'later' ? $get('publish_at') : null)]),
            // Not saved with the form: the Create/Edit pages hand the choice to AnnouncementPins (one pin per scope).
            Toggle::make('is_pinned')->label(__('terms.admin_form.pin'))->live()->dehydrated(false)
                ->helperText(__('terms.admin_form.pin_live_only'))
                ->rules([fn (Get $get, ?Announcement $record) => self::pinRule($get, $record)]),
            // A private message is always emailed (if the member allows it) and never on the homepage.
            Toggle::make('send_email')->label(__('terms.admin_form.email'))
                ->helperText(__('terms.admin_form.email_hint'))
                ->visible(fn (Get $get) => blank($get('recipient_id'))),
            Toggle::make('is_public')->label(__('terms.admin_form.homepage'))
                ->visible(fn (Get $get) => blank($get('recipient_id'))),
        ]);
    }

    /** Editor state (HTML or the editor's JSON) as cleaned HTML. Never throws, so the live preview cannot break the form. */
    public static function editorHtml(mixed $state): string
    {
        if (blank($state)) {
            return '';
        }

        try {
            $html = is_string($state) ? self::editorState($state) : RichContentRenderer::make($state)
                ->fileAttachmentsDisk(PhotoDisk::name())
                ->toUnsafeHtml();
        } catch (\Throwable) {
            return '';
        }

        return AnnouncementHtml::clean($html);
    }

    /** Editor HTML as it is; a plain text (an older post, a prefill) as paragraphs with its line breaks. */
    public static function editorState(mixed $state): mixed
    {
        if (! is_string($state) || str_starts_with(ltrim($state), '<')) {
            return $state;
        }

        return AnnouncementHtml::fromPlain($state);
    }

    private static function previewHtml(mixed $state): string
    {
        return self::editorHtml($state);
    }

    /**
     * The form's `body` (editor HTML) becomes body_html (cleaned) and body (its plain text). Used by the Create and Edit pages.
     */
    public static function splitBody(array $data): array
    {
        if (! array_key_exists('body', $data)) {
            return $data;
        }

        $html = self::editorHtml($data['body']);
        $data['body_html'] = $html;
        $data['body'] = AnnouncementHtml::plain($html);

        return $data;
    }

    /** Some words are needed, the text stays email-sized (2,000 characters), and the HTML fits its column. */
    private static function bodyRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $html = self::editorHtml($value);
            $plain = AnnouncementHtml::plain($html);

            if ($plain === '' && ! str_contains($html, '<img')) {
                $fail(__('validation.required', ['attribute' => 'message']));
            } elseif (mb_strlen($plain) > 2000) {
                $fail(__('validation.max.string', ['attribute' => 'message', 'max' => 2000]));
            } elseif (strlen($html) > AnnouncementHtml::MAX_HTML) {
                $fail(__('terms.admin_form.rich_too_long'));
            }
        };
    }

    /** Half-typed or invalid dates become null so the preview never errors. */
    private static function safeDate(mixed $value): ?Carbon
    {
        if (blank($value)) {
            return null;
        }

        try {
            return Carbon::parse($value, config('app.timezone'));
        } catch (\Throwable) {
            return null;
        }
    }

    private static function previewBranch(mixed $selected): string
    {
        $branchId = self::isSuperAdmin() ? $selected : auth()->user()?->branch_id;

        return filled($branchId) ? (string) Branch::query()->whereKey($branchId)->value('name') : __('terms.admin_form.preview_all');
    }

    /** A scheduled time must still be ahead; otherwise the admin should choose Post now. */
    private static function futureRule(mixed $when): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($when): void {
            if ($when === 'later' && filled($value) && Carbon::parse($value, config('app.timezone'))->lte(now())) {
                $fail(__('terms.admin_form.schedule_in_past'));
            }
        };
    }

    /** Expiry must come after the publish time (or be in the future when posting now or saving a draft). */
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
                $fail(__('terms.admin_form.expires_after'));
            }
        };
    }

    private static function statusLook(string $status): StatusLook
    {
        return match ($status) {
            Announcement::STATUS_LIVE, 'pinned' => StatusLook::Good,
            Announcement::STATUS_SCHEDULED => StatusLook::Waiting,
            Announcement::STATUS_EXPIRED => StatusLook::Off,
            default => StatusLook::NeedsYou,
        };
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['branch', 'recipient:id,name'])->ordered())
            ->columns([
                NameColumn::make('title')->searchable()->limit(60)
                    ->ringIcon(Heroicon::OutlinedMegaphone)
                    ->details(fn (Announcement $record) => [
                        ['lg', self::isSuperAdmin() ? ($record->branch?->name ?? 'All branches') : null],
                        ['xl', $record->recipient?->name ?? __('terms.admin_form.recipient_everyone')],
                        ['lg', $record->publish_at?->timezone(config('app.timezone'))->format('M j, Y g:i A') ?? 'Not posted yet'],
                        ['xl', $record->expires_at ? __('terms.lists.ends', ['date' => $record->expires_at->timezone(config('app.timezone'))->format('M j, Y')]) : null],
                    ]),
                TextColumn::make('branch.name')->label('Branch')->default('All branches')->visible(fn () => self::isSuperAdmin())->visibleFrom('lg'),
                TextColumn::make('recipient.name')->label(__('terms.admin_form.recipient_column'))->placeholder(__('terms.admin_form.recipient_everyone'))->color('gray')->visibleFrom('xl'),
                // One tag cell: the status pill, plus a "Pinned" pill when it is pinned.
                TextColumn::make('status')
                    ->badge()
                    ->state(fn (Announcement $record) => array_values(array_filter([$record->status(), $record->is_pinned ? 'pinned' : null])))
                    ->formatStateUsing(fn (string $state) => $state === 'pinned' ? 'Pinned' : __('terms.announcement.'.$state))
                    ->color(fn (string $state) => self::statusLook($state)->color())
                    ->icon(fn (string $state) => $state === 'pinned' ? Heroicon::OutlinedBookmark : self::statusLook($state)->icon()),
                TextColumn::make('publish_at')
                    ->label('Publishes')
                    ->dateTime('M j, Y g:i A')
                    ->placeholder('Not posted yet')
                    ->color('gray')
                    ->extraAttributes(['class' => 'cog-mono'])
                    ->sortable()
                    ->visibleFrom('lg'),
                TextColumn::make('expires_at')
                    ->label('Ends')
                    ->dateTime('M j, Y g:i A')
                    ->placeholder('Never')
                    ->color('gray')
                    ->extraAttributes(['class' => 'cog-mono'])
                    ->visibleFrom('xl'),
            ])
            ->emptyStateIcon(Heroicon::OutlinedMegaphone)
            ->emptyStateHeading(EmptyText::heading('No announcements yet'))
            ->emptyStateDescription(EmptyText::body('Post news for your members here. Pin the important one so it stays on top.'))
            ->emptyStateActions([
                CreateAction::make()
                    ->label('New announcement')
                    ->icon(null)
                    ->button(),
            ])
            ->filtersTriggerAction(fn (Action $action) => $action->button()->label('Filters'))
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
                        Announcement::STATUS_DRAFT => __('terms.announcement.draft'),
                        Announcement::STATUS_SCHEDULED => __('terms.announcement.scheduled'),
                        Announcement::STATUS_LIVE => __('terms.announcement.live'),
                        Announcement::STATUS_EXPIRED => __('terms.announcement.expired'),
                    ])
                    ->query(fn (Builder $query, array $data) => filled($data['value'] ?? null) ? $query->withStatus($data['value']) : $query),
                TernaryFilter::make('is_pinned')->label('Pinned'),
            ])
            ->recordUrl(fn (Announcement $record) => self::getUrl('edit', ['record' => $record]))
            ->recordActions([
                // One outline button per row (like the admin home To do rows); delete sits in the ⋮ menu.
                EditAction::make()
                    ->label('Edit')
                    ->icon(null)
                    ->color('primary')
                    ->button()
                    ->outlined(),
                ActionGroup::make([
                    // Same rules as the form's pin switch (AnnouncementPins: live posts only, one pin per scope).
                    Action::make('pin')
                        ->label(__('terms.admin_form.pin_action'))
                        ->icon(Heroicon::OutlinedBookmark)
                        ->visible(fn (Announcement $record) => ! $record->is_pinned && $record->status() === Announcement::STATUS_LIVE && Gate::allows('pin', $record))
                        ->action(fn (Announcement $record) => app(AnnouncementPins::class)->pin(auth()->user(), $record)),
                    Action::make('unpin')
                        ->label(__('terms.admin_form.unpin_action'))
                        ->icon(Heroicon::OutlinedBookmarkSlash)
                        ->visible(fn (Announcement $record) => $record->is_pinned && Gate::allows('unpin', $record))
                        ->action(fn (Announcement $record) => app(AnnouncementPins::class)->unpin(auth()->user(), $record)),
                    DeleteAction::make(),
                ])->tooltip('More actions'),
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
