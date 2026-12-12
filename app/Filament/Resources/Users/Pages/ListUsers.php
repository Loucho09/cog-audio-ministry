<?php

namespace App\Filament\Resources\Users\Pages;

use App\Actions\ImportMembers;
use App\Filament\Resources\Users\UserResource;
use App\Models\Branch;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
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
        ];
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
