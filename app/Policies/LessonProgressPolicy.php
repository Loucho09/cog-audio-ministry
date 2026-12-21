<?php

namespace App\Policies;

use App\Models\User;

/**
 * Virtual basic training. Any account with a ministry role may take the lessons and save its own score.
 * Own-only is built in: TrainingLessons always writes for the signed-in user, never for an id from input.
 */
class LessonProgressPolicy
{
    public function create(User $user): bool
    {
        return $user->hasAnyRole(['member', 'branch-admin', 'super-admin']);
    }

    /** Admin "Training progress" page. Which members they see is limited by User::visibleTo (own branch for branch-admins). */
    public function viewAny(User $user): bool
    {
        return $user->hasAdminAccess();
    }
}
