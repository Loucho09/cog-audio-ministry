<?php

namespace App\Policies;

use App\Models\Announcement;
use App\Models\User;

/**
 * Branch-admins manage only their own branch's announcements; all-branch posts
 * (branch_id null) are super-admin only. Super-admin passes via Gate::before.
 * A new private message needs its member to be in the admin's branch (messageMember, checked when the recipient is set).
 * An existing post is managed by its post branch only, so a private message is never stranded when its member moves branch.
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

    /** Admins who may pin it, or the member a private message is for ("Got it" on their dashboard). */
    public function unpin(User $user, Announcement $announcement): bool
    {
        return ($announcement->recipient_id !== null && (int) $announcement->recipient_id === (int) $user->id)
            || $this->pin($user, $announcement);
    }

    /**
     * Send a private message to this member: only admins of the member's own branch.
     * The super-admin passes via Gate::before even for a null member (unknown id), so callers must still check the
     * member exists and is in the post's branch (AnnouncementResource::applyRecipient does).
     */
    public function messageMember(User $user, ?User $member): bool
    {
        return $member !== null
            && $member->branch_id !== null
            && $this->viewAny($user)
            && (int) $member->branch_id === (int) $user->branch_id;
    }
}
