<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\DutyRole;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Duty roles a branch can fill ("Sound desk", "Live stream"). */
class DutyRoles
{
    public function __construct(private readonly Gate $gate) {}

    /**
     * "Add a role" from the roster: reuses the branch's role with the same name (any case), switching it back on
     * if it was turned off, or creates it at the end of the list.
     *
     * @throws AuthorizationException when $admin may not add roles to $branch
     * @throws ValidationException (name) when the tidied name is not 2 to 50 characters
     */
    public function addForBranch(User $admin, Branch $branch, string $name): DutyRole
    {
        $this->gate->forUser($admin)->authorize('create', DutyRole::class);
        $this->gate->forUser($admin)->authorize('view', $branch);

        $name = trim(preg_replace('/\s+/u', ' ', $name) ?? '');
        $length = mb_strlen($name);

        if ($length < 2 || $length > 50) {
            throw ValidationException::withMessages(['name' => __('roster.roles.name')]);
        }

        try {
            return DB::transaction(fn () => $this->findOrCreate($branch, $name));
        } catch (UniqueConstraintViolationException) {
            // Someone added the same name a moment ago: use theirs.
            return $this->findOrCreate($branch, $name);
        }
    }

    private function findOrCreate(Branch $branch, string $name): DutyRole
    {
        $existing = DutyRole::query()
            ->where('branch_id', $branch->id)
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])
            ->lockForUpdate()
            ->first();

        if ($existing !== null) {
            if (! $existing->is_active) {
                $existing->update(['is_active' => true]);
            }

            return $existing;
        }

        $last = DutyRole::query()->where('branch_id', $branch->id)->max('sort_order');

        return DutyRole::create([
            'branch_id' => $branch->id,
            'name' => $name,
            'sort_order' => $last === null ? 0 : (int) $last + 1,
            'is_active' => true,
        ]);
    }
}
