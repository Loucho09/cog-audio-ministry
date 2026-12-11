<?php

namespace App\Filament\Resources\Users\Pages;

use App\Actions\AssignRole;
use App\Filament\Concerns\ReturnsToResourceList;
use App\Filament\Resources\Users\Schemas\RegularDutiesSection;
use App\Filament\Resources\Users\UserResource;
use App\Filament\Support\FillNotice;
use App\Models\User;
use App\Services\RegularVolunteers;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EditUser extends EditRecord
{
    use ReturnsToResourceList;

    protected static string $resource = UserResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        return [...$data, ...RegularDutiesSection::state($this->getRecord())];
    }

    /**
     * Only a super-admin may change branch and role (role via AssignRole only).
     * Anyone else is limited to the name and the regular duties, whatever the request contains.
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var User $record */
        $actor = auth()->user();

        if (! $actor->hasRole('super-admin')) {
            $this->saveRegularDuties($record, $data);
            $record->update(Arr::only($data, ['name']));

            return $record;
        }

        if ($actor->is($record)) {
            // A super-admin cannot change their own role or branch.
            unset($data['role'], $data['branch_id']);
        }

        $newBranch = array_key_exists('branch_id', $data) ? ($data['branch_id'] ?: null) : $record->branch_id;
        if ($newBranch != $record->branch_id && $this->hasUpcomingDuties($record)) {
            Notification::make()->danger()->title('Cannot move this user')
                ->body("{$record->name} still has upcoming duties in their current branch. Remove those duties first, then move them.")->send();
            $this->halt();
        }

        // A new branch or role removes the regular duties (User::booted, AssignRole), so they are not checked or saved here.
        if ($newBranch == $record->branch_id && ($data['role'] ?? 'member') === 'member') {
            $this->saveRegularDuties($record, $data);
        }

        try {
            DB::transaction(function () use ($record, $data, $actor): void {
                $wasAdmin = $record->hasRole('branch-admin');
                $oldBranch = $record->branch_id;

                $record->fill(Arr::only($data, ['name', 'email']));

                if (array_key_exists('branch_id', $data)) {
                    $record->branch_id = $data['branch_id'] ?: null;
                }

                $record->save();

                $role = $data['role'] ?? null;

                if ($role !== null && $role !== $record->getRoleNames()->first()) {
                    app(AssignRole::class)->handle($actor, $record, $role);
                }

                if ($record->hasRole('branch-admin')) {
                    // Branch roles need a branch (AssignRole only checks when the role changes).
                    if ($record->branch_id === null) {
                        throw ValidationException::withMessages([
                            'branch_id' => 'A branch-admin needs a branch.',
                        ]);
                    }

                    // Only check when becoming an admin or moving an admin to another branch;
                    // a plain rename in an already over-limit branch must still save.
                    if (! $wasAdmin || $record->branch_id != $oldBranch) {
                        app(AssignRole::class)->assertAdminSlotFree($record, 'branch_id');
                    }
                }
            });
        } catch (ValidationException $e) {
            $record->refresh();

            throw UserResource::formErrors($e);
        } catch (AuthorizationException $e) {
            $record->refresh();
            Notification::make()->danger()->title('Not allowed')->body($e->getMessage())->send();
            $this->halt();
        }

        return $record;
    }

    /**
     * Saved first and on its own: a refused duty stops the page before anything else is saved, and the duties it gives take
     * their locks (event, then member) outside the transaction that changes the member.
     *
     * @param  array<string, mixed>  $data  no 'regular_duties' key when the section is not shown for this person
     *
     * @throws ValidationException on the repeater fields
     */
    private function saveRegularDuties(User $record, array $data): void
    {
        if (! array_key_exists('regular_duties', $data)) {
            return;
        }

        try {
            $result = app(RegularVolunteers::class)->set(auth()->user(), $record, $data['regular_duties'] ?? [], (bool) ($data['tell_regular'] ?? false));
        } catch (ValidationException $e) {
            // duties.N.field -> the Nth repeater row, which Filament knows by its own key.
            $rows = array_keys($this->data['regular_duties'] ?? []);
            $this->dispatch('form-validation-error', livewireId: $this->getId()); // scroll to the row, like Filament's own rules do

            throw UserResource::formErrors(ValidationException::withMessages(
                collect($e->errors())->mapWithKeys(function (array $messages, string $key) use ($rows) {
                    [, $row, $field] = explode('.', $key);

                    return ["regular_duties.{$rows[(int) $row]}.$field" => $messages];
                })->all(),
            ));
        } catch (AuthorizationException $e) {
            Notification::make()->danger()->title('Not allowed')->body($e->getMessage())->send();
            $this->halt();
        }

        if ($result->lines() !== []) {
            FillNotice::make(__('roster.regulars.heading'), $result)->send();
        }
    }

    /** Duties on events that have not started yet (past duties stay as history). */
    private function hasUpcomingDuties(User $record): bool
    {
        return $record->dutyAssignments()
            ->whereHas('event', fn ($q) => $q->where('starts_at', '>', now()))
            ->exists();
    }

    protected function getHeaderActions(): array
    {
        return [
            // Outline: the form's "Save changes" is the one filled button on this page.
            UserResource::temporaryPasswordAction()->outlined(),
            UserResource::resendAction()->outlined(),
            DeleteAction::make()
                ->visible(fn () => UserResource::isSuperAdmin())
                ->before(function (DeleteAction $action, User $record) {
                    if ($record->dutyAssignments()->exists()) {
                        Notification::make()->danger()->title('Cannot delete')
                            ->body("{$record->name} has duty history, so the account can't be deleted.")->send();
                        $action->cancel();
                    }
                })
                ->using(fn (User $record) => UserResource::deleteUser($record))
                ->failureNotificationTitle('Cannot delete yourself or the last super-admin'),
        ];
    }
}
