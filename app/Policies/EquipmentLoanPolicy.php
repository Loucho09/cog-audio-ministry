<?php

namespace App\Policies;

use App\Models\EquipmentLoan;
use App\Models\User;

/**
 * Loans change only through EquipmentLoanService, so branch-admins can read
 * them but never create, edit or delete them directly. Super-admin passes
 * every ability via Gate::before, so the Filament resource must also hide
 * create/edit/delete (canCreate/canEdit/canDelete false); this policy alone
 * does not stop super-admin.
 */
class EquipmentLoanPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->branch_id !== null && $user->hasRole('branch-admin');
    }

    public function view(User $user, EquipmentLoan $loan): bool
    {
        return $this->viewAny($user) && $loan->belongsToBranch($user->branch_id);
    }

    /** Nudge the borrower of an overdue loan: admins of the loan's branch (super-admin passes Gate::before). */
    public function remind(User $user, EquipmentLoan $loan): bool
    {
        return $this->view($user, $loan);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, EquipmentLoan $loan): bool
    {
        return false;
    }

    public function delete(User $user, EquipmentLoan $loan): bool
    {
        return false;
    }
}
