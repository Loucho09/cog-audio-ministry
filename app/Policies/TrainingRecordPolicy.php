<?php

namespace App\Policies;

use App\Models\TrainingRecord;
use App\Models\User;

/** Branch-admins manage their own branch records; super-admin passes via Gate::before. Members get nothing in admin. */
class TrainingRecordPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->branch_id !== null && $user->hasRole('branch-admin');
    }

    public function view(User $user, TrainingRecord $record): bool
    {
        return $this->viewAny($user) && $record->belongsToBranch($user->branch_id);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, TrainingRecord $record): bool
    {
        return $this->view($user, $record);
    }

    public function delete(User $user, TrainingRecord $record): bool
    {
        return $this->update($user, $record);
    }
}
