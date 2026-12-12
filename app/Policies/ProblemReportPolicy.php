<?php

namespace App\Policies;

use App\Models\ProblemReport;
use App\Models\User;

/** Problem reports are read and resolved by super-admin only (via Gate::before). Members file them from /report-problem. */
class ProblemReportPolicy
{
    public function viewAny(User $user): bool
    {
        return false;
    }

    public function view(User $user, ProblemReport $report): bool
    {
        return false;
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, ProblemReport $report): bool
    {
        return false;
    }

    public function delete(User $user, ProblemReport $report): bool
    {
        return false;
    }
}
