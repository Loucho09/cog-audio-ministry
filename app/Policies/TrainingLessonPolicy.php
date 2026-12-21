<?php

namespace App\Policies;

use App\Models\TrainingLesson;
use App\Models\User;

/**
 * Training lesson content is shared by every branch and edited by the super-admin only (Gate::before lets them in).
 * Everyone else is denied. Gate::before also allows create/delete for super-admin, so TrainingLessonResource repeats
 * "never create or delete" in canCreate()/canDelete(): lessons need a code guide, and are unpublished instead.
 */
class TrainingLessonPolicy
{
    public function viewAny(User $user): bool
    {
        return false;
    }

    public function view(User $user, TrainingLesson $lesson): bool
    {
        return false;
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, TrainingLesson $lesson): bool
    {
        return false;
    }

    public function delete(User $user, TrainingLesson $lesson): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    public function reorder(User $user): bool
    {
        return false;
    }

    public function restore(User $user, TrainingLesson $lesson): bool
    {
        return false;
    }

    public function restoreAny(User $user): bool
    {
        return false;
    }

    public function forceDelete(User $user, TrainingLesson $lesson): bool
    {
        return false;
    }

    public function forceDeleteAny(User $user): bool
    {
        return false;
    }

    public function replicate(User $user, TrainingLesson $lesson): bool
    {
        return false;
    }
}
