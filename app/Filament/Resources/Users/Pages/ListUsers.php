<?php

namespace App\Filament\Resources\Users\Pages;

use App\Actions\ImportMembers;
use App\Filament\Pages\FacebookLinks;
use App\Filament\Resources\Users\UserResource;
use App\Models\Branch;
use App\Support\HomeRedirect;
use App\Support\SignInAs;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class ListUsers extends ListRecords
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        // One filled primary per screen: super-admins add members here; branch admins add them by approving applications.
        return [
            CreateAction::make()->icon(Heroicon::OutlinedUserPlus),
            self::importAction(),
            UserResource::reviewApplicationsAction(),
            self::signInAsBranchAction(),
            Action::make('facebookLinks')
                ->label(__('admin_facebook.title'))
                ->icon(Heroicon::OutlinedLink)
                ->color('gray')
                ->url(FacebookLinks::getUrl()),
        ];
    }

    /**
     * Super-admin only: pick a branch, then sign in as that branch's admin (App\Support\SignInAs). A branch with one admin
     * signs in straight away; with several, a second list asks which; a branch with none cannot be picked.
     */
    public static function signInAsBranchAction(): Action
    {
        return Action::make('signInAsBranch')
            ->label(__('sign_in_as.action'))
            ->icon(Heroicon::OutlinedArrowRightEndOnRectangle)
            ->color('gray')
            ->visible(fn () => (bool) auth()->user()?->hasRole('super-admin'))
            ->modalHeading(__('sign_in_as.heading'))
            ->modalDescription(__('sign_in_as.description'))
            ->modalSubmitActionLabel(__('sign_in_as.confirm'))
            ->schema([
                Select::make('branch_id')
                    ->label(__('sign_in_as.branch'))
                    ->options(fn () => SignInAs::branchOptions())
                    ->disableOptionWhen(fn ($value) => SignInAs::adminsFor((int) $value)->isEmpty())
                    ->required()
                    ->live(),
                Select::make('user_id')
                    ->label(__('sign_in_as.which_admin'))
                    ->options(fn (Get $get) => SignInAs::adminsFor((int) $get('branch_id'))->pluck('name', 'id')->all())
                    ->visible(fn (Get $get) => SignInAs::adminsFor((int) $get('branch_id'))->count() > 1)
                    ->required(),
            ])
            ->action(function (array $data, $livewire): void {
                $user = auth()->user();
                $target = SignInAs::targetFor((int) ($data['branch_id'] ?? 0), isset($data['user_id']) ? (int) $data['user_id'] : null);

                if ($target === null || ! SignInAs::allowed($user, $target)) {
                    Notification::make()->danger()->title(__('sign_in_as.none'))->send();

                    return;
                }

                SignInAs::start(request(), $user, $target);
                $livewire->redirect(HomeRedirect::url($target));
            });
    }

    /** Add many members from one CSV file (App\Actions\ImportMembers). Super-admin only, like adding one member. */
    public static function importAction(): Action
    {
        return Action::make('importMembers')
            ->label('Import members')
            ->icon(Heroicon::OutlinedArrowUpTray)
            ->color('gray')
            ->visible(fn () => UserResource::isSuperAdmin())
            ->modalHeading('Import members from a CSV file')
            ->modalDescription('Save your sheet as CSV. The first row names the columns: name and email are needed, phone and facebook are optional. People whose email already has an account are skipped.')
            ->modalSubmitActionLabel('Import')
            ->schema([
                FileUpload::make('file')
                    ->label('CSV file')
                    ->acceptedFileTypes(['text/csv', 'text/plain', 'application/csv', 'application/vnd.ms-excel'])
                    ->maxSize(2048)
                    ->storeFiles(false)
                    ->required(),
                Select::make('branch_id')
                    ->label('Branch')
                    ->options(fn () => Branch::query()->orderBy('name')->pluck('name', 'id'))
                    ->required(),
                Toggle::make('send_welcome')
                    ->label('Send each new member the welcome email')
                    ->helperText('The email has a link to set their password. Leave off to send later from each member\'s page, or let them use "Forgot password".')
                    ->default(false),
            ])
            ->action(function (array $data): void {
                $file = $data['file'];
                $csv = $file instanceof TemporaryUploadedFile ? (string) $file->get() : '';
                $branch = Branch::query()->find($data['branch_id']);

                try {
                    abort_if($branch === null, 422);
                    $result = app(ImportMembers::class)->handle(auth()->user(), $csv, $branch, (bool) ($data['send_welcome'] ?? false));
                } catch (\InvalidArgumentException $e) {
                    Notification::make()->danger()->title('Could not read the file')->body($e->getMessage())->send();

                    return;
                } catch (AuthorizationException $e) {
                    Notification::make()->danger()->title('Not allowed')->body($e->getMessage())->send();

                    return;
                } finally {
                    if ($file instanceof TemporaryUploadedFile) {
                        $file->delete();
                    }
                }

                $body = "Added {$result['created']}. Skipped {$result['skipped']} that already have an account.";
                if ($result['emailed'] > 0) {
                    $body .= " Sent {$result['emailed']} welcome emails.";
                }
                if ($result['invalid'] !== []) {
                    $body .= ' Could not add '.count($result['invalid']).': '.implode(' ', array_slice($result['invalid'], 0, 5));
                }

                Notification::make()->success()->title('Import finished')->body($body)->persistent()->send();
            });
    }

    /** Quick views. Counts start from the resource query, so they stay branch scoped. */
    public function getTabs(): array
    {
        $admins = fn (Builder $query) => $query->whereHas('roles', fn (Builder $r) => $r->whereIn('name', ['super-admin', 'branch-admin']));
        $members = fn (Builder $query) => $query->whereHas('roles', fn (Builder $r) => $r->where('name', 'member'));
        $attention = fn (Builder $query) => $query->needsAttention(UserResource::isSuperAdmin());

        $count = function (?callable $scope = null): int {
            $query = UserResource::getEloquentQuery();

            if ($scope) {
                $scope($query);
            }

            return $query->count();
        };

        $needsAttention = $count($attention);

        return [
            'all' => Tab::make('All')
                ->icon(Heroicon::OutlinedUsers)
                ->badge($count()),
            'admins' => Tab::make('Admins')
                ->icon(Heroicon::OutlinedShieldCheck)
                ->badge($count($admins))
                ->modifyQueryUsing($admins),
            'members' => Tab::make('Members')
                ->icon(Heroicon::OutlinedUser)
                ->badge($count($members))
                ->modifyQueryUsing($members),
            'attention' => Tab::make('Needs attention')
                ->icon(Heroicon::OutlinedExclamationTriangle)
                ->badge($needsAttention ?: null)
                ->badgeColor('warning')
                ->modifyQueryUsing($attention),
        ];
    }
}
