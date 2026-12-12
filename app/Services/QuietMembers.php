<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Members who may need a friendly check-in: no duty in the last 60 days (and none coming up) and no sign-in for 60 days.
 * A member who has not signed in since sign-ins were first recorded counts only once their account is 60 days old.
 */
class QuietMembers
{
    public const DAYS = 60;

    /** @return Collection<int, User> */
    public function list(?int $branchId = null): Collection
    {
        $since = now()->subDays(self::DAYS);

        return User::query()
            ->whereHas('roles', fn (Builder $roles) => $roles->where('name', 'member'))
            ->whereDoesntHave('roles', fn (Builder $roles) => $roles->whereIn('name', ['super-admin', 'branch-admin']))
            ->when($branchId !== null, fn (Builder $q) => $q->where('branch_id', $branchId))
            ->whereDoesntHave('dutyAssignments', fn (Builder $q) => $q->active()
                ->whereHas('event', fn (Builder $e) => $e->where('starts_at', '>=', $since)))
            ->where(fn (Builder $q) => $q->where('last_seen_at', '<', $since)
                ->orWhere(fn (Builder $never) => $never->whereNull('last_seen_at')->where('created_at', '<', $since)))
            ->with('branch:id,name')
            ->orderBy('name')
            ->get();
    }

    /** What a leader can send them (copy and paste). Warm and simple, no pressure. */
    public static function message(User $member): string
    {
        return __('roster.quiet.message', ['name' => explode(' ', trim((string) $member->name))[0] ?: $member->name]);
    }
}
