<?php

namespace App\Policies;

use App\Models\MemberStory;
use App\Models\User;

/** Homepage stories are site-wide: only super-admin (via Gate::before) manages them. */
class MemberStoryPolicy
{
    public function viewAny(User $user): bool
    {
        return false;
    }

    public function view(User $user, MemberStory $story): bool
    {
        return false;
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, MemberStory $story): bool
    {
        return false;
    }

    public function delete(User $user, MemberStory $story): bool
    {
        return false;
    }
}
