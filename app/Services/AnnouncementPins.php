<?php

namespace App\Services;

use App\Models\Announcement;
use App\Models\Branch;
use App\Models\User;
use App\Notifications\AnnouncementPosted;
use App\Support\SeenCount;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * One pinned announcement per scope (each branch, plus the all-branches scope).
 * Only this service sets is_pinned / pinned_at.
 */
class AnnouncementPins
{
    /** @throws AuthorizationException */
    public function pin(User $actor, Announcement $announcement): Announcement
    {
        Gate::forUser($actor)->authorize('pin', $announcement);

        // Only a published post can be the pin, so a draft never replaces a live pin.
        if ($announcement->status() !== Announcement::STATUS_LIVE) {
            throw ValidationException::withMessages(['is_pinned' => __('terms.admin_form.pin_live_only')]);
        }

        DB::transaction(function () use ($announcement) {
            $scope = Announcement::query()
                ->where('is_pinned', true)
                ->whereKeyNot($announcement->getKey())
                ->when(
                    $announcement->branch_id === null,
                    fn ($q) => $q->whereNull('branch_id'),
                    fn ($q) => $q->where('branch_id', $announcement->branch_id),
                );

            // Lock the scope's current pins so two admins pinning at once run one after the other.
            (clone $scope)->lockForUpdate()->pluck('id');
            $scope->update(['is_pinned' => false, 'pinned_at' => null]);

            $announcement->forceFill(['is_pinned' => true, 'pinned_at' => now()])->save();
        });

        return $announcement->fresh();
    }

    /** @throws AuthorizationException */
    public function unpin(User $actor, Announcement $announcement): Announcement
    {
        Gate::forUser($actor)->authorize('pin', $announcement);

        $announcement->forceFill(['is_pinned' => false, 'pinned_at' => null])->save();

        return $announcement->fresh();
    }

    /**
     * Live pins the viewer may see: all-branches first, then branch pins (newest first).
     *
     * @return Collection<int, Announcement>
     */
    public function pinnedFor(?User $viewer): Collection
    {
        if ($viewer === null) {
            return new Collection;
        }

        $query = Announcement::query()->with('branch')->live()->where('is_pinned', true);

        if (! $viewer->hasRole('super-admin')) {
            $query->forMember($viewer);
        }

        return $query
            ->orderByRaw('branch_id is null desc')
            ->orderByDesc('pinned_at')
            ->orderByDesc('id')
            ->get();
    }

    /**
     * The admin home view: pins the viewer may see, narrowed to one branch (plus the all-branches pin) when $branch is chosen.
     *
     * @return Collection<int, Announcement>
     */
    public function pinnedForBranch(User $viewer, ?Branch $branch): Collection
    {
        return $this->pinnedFor($viewer)
            ->when($branch !== null, fn (Collection $pins) => $pins->filter(
                fn (Announcement $pin) => $pin->branch_id === null || (int) $pin->branch_id === (int) $branch->id,
            ))
            ->values();
    }

    /** How many members were sent this announcement (AnnouncementPosted notifications) and how many opened it. */
    public function seenBy(Announcement $announcement): SeenCount
    {
        $sent = DatabaseNotification::query()
            ->where('type', AnnouncementPosted::class)
            ->where('data->announcement_id', $announcement->getKey());

        return new SeenCount(
            seen: (clone $sent)->whereNotNull('read_at')->count(),
            total: $sent->count(),
        );
    }
}
