<?php

namespace App\Policies;

use App\Models\PracticeSong;
use App\Models\User;

/**
 * Practice songs in /admin. Branch-admins see and add songs (shared with every branch) and change their own branch's
 * songs or the ones they uploaded; super-admin passes via Gate::before. Members play songs in the mixer, never here.
 */
class PracticeSongPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->branch_id !== null && $user->hasRole('branch-admin');
    }

    public function view(User $user, PracticeSong $song): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, PracticeSong $song): bool
    {
        return $this->viewAny($user)
            && ((int) $song->branch_id === (int) $user->branch_id || (int) $song->uploaded_by === (int) $user->id);
    }

    public function delete(User $user, PracticeSong $song): bool
    {
        return $this->update($user, $song);
    }
}
