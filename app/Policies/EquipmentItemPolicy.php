<?php

namespace App\Policies;

use App\Models\EquipmentItem;
use App\Models\User;

/** Branch-admins manage their own branch gear; super-admin passes via Gate::before. */
class EquipmentItemPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->branch_id !== null && $user->hasRole('branch-admin');
    }

    public function view(User $user, EquipmentItem $item): bool
    {
        return $this->viewAny($user) && $item->belongsToBranch($user->branch_id);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, EquipmentItem $item): bool
    {
        return $this->view($user, $item);
    }

    /** Mark a weekly check: the same admins who may edit the item. */
    public function check(User $user, EquipmentItem $item): bool
    {
        return $this->update($user, $item);
    }

    public function delete(User $user, EquipmentItem $item): bool
    {
        return $this->update($user, $item);
    }
}
