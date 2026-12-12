<?php

namespace App\Policies;

use App\Models\Supply;
use App\Models\User;

/** Branch-admins manage their own branch supplies; super-admin passes via Gate::before. */
class SupplyPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->branch_id !== null && $user->hasRole('branch-admin');
    }

    public function view(User $user, Supply $supply): bool
    {
        return $this->viewAny($user) && $supply->belongsToBranch($user->branch_id);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, Supply $supply): bool
    {
        return $this->view($user, $supply);
    }

    public function delete(User $user, Supply $supply): bool
    {
        return $this->update($user, $supply);
    }
}
