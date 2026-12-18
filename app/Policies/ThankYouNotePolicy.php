<?php

namespace App\Policies;

use App\Models\ThankYouNote;
use App\Models\User;
use App\Services\ThankYouNotes;

/**
 * Thank-you notes. Sending and deleting are personal (Gate::before leaves them to this policy, even for the super-admin);
 * the sending rules live in App\Services\ThankYouNotes.
 */
class ThankYouNotePolicy
{
    /** Admin list: a branch-admin with a branch, or super-admin (also allowed by Gate::before). */
    public function viewAny(User $user): bool
    {
        return $user->hasRole('super-admin') || ($user->branch_id !== null && $user->hasRole('branch-admin'));
    }

    public function view(User $user, ThankYouNote $note): bool
    {
        return $this->viewAny($user) && ($user->hasRole('super-admin') || $note->belongsToBranch($user->branch_id));
    }

    public function create(User $user, ?User $recipient = null): bool
    {
        return $recipient !== null && app(ThankYouNotes::class)->canThank($user, $recipient);
    }

    /** Nobody edits someone else's words. */
    public function update(User $user, ThankYouNote $note): bool
    {
        return false;
    }

    /** The recipient, or an admin of the note's branch. */
    public function hide(User $user, ThankYouNote $note): bool
    {
        return (int) $note->recipient_id === (int) $user->id || $this->view($user, $note);
    }

    public function unhide(User $user, ThankYouNote $note): bool
    {
        return $this->view($user, $note);
    }

    /** Only the sender, any time. */
    public function delete(User $user, ThankYouNote $note): bool
    {
        return (int) $note->sender_id === (int) $user->id;
    }
}
