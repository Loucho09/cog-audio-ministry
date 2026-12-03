<?php

namespace App\Policies;

use App\Models\Announcement;
use App\Models\User;

/**
 * Branch-admins manage only their own branch's announcements; all-branch posts
 * (branch_id null) are super-admin only. Super-admin passes via Gate::before.
 */
class AnnouncementPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->branch_id !== null && $user->hasRole('branch-admin');
    }

    public function view(User $user, Announcement $announcement): bool
    {
        return $this->viewAny($user) && $announcement->belongsToBranch($user->branch_id);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, Announcement $announcement): bool
    {
        return $this->view($user, $announcement);
    }

    public function delete(User $user, Announcement $announcement): bool
    {
        return $this->view($user, $announcement);
    }

    public function pin(User $user, Announcement $announcement): bool
    {
        return $this->update($user, $announcement);
    }
}
