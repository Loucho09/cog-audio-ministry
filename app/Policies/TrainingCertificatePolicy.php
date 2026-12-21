<?php

namespace App\Policies;

use App\Models\TrainingCertificate;
use App\Models\User;

/**
 * Basic training certificates (App\Services\TrainingCertificates calls these, so every caller is covered).
 * Members only ever see their own certificate: the service reads it for the signed-in user, never for an id from input.
 */
class TrainingCertificatePolicy
{
    /**
     * Confirm a member's in-person practical: a branch-admin, for a `member` of their own branch (central branch scope),
     * never another admin. The super-admin never reaches this (Gate::before); TrainingCertificates::confirmPractical
     * refuses self-confirmation for everyone, the super-admin included.
     */
    public function confirmPractical(User $user, User $member): bool
    {
        return $user->hasAdminAccess()
            && $user->id !== $member->id
            && $member->hasRole('member')
            && User::query()->visibleTo($user)->whereKey($member->id)->exists();
    }

    /** Only the super-admin can revoke a certificate. */
    public function revoke(User $user, TrainingCertificate $certificate): bool
    {
        return $user->hasRole('super-admin');
    }
}
