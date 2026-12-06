<?php

namespace App\Policies;

use App\Models\Skill;
use App\Models\User;

/**
 * Skills are a shared catalogue: branch-admins may read them, only super-admin
 * (via Gate::before) may change them. A skill with training records is retired
 * with is_active, never deleted. Gate::before skips this policy for super-admin,
 * so the Filament resource repeats the delete rule in canDelete().
 */
class SkillPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->branch_id !== null && $user->hasRole('branch-admin');
    }

    public function view(User $user, Skill $skill): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Skill $skill): bool
    {
        return false;
    }

    public function delete(User $user, Skill $skill): bool
    {
        return false;
    }
}
