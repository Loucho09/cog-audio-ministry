<?php

namespace App\Services;

use App\Jobs\NotifyAnnouncementRecipients;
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
            // A private message has its own scope (one pin per member), so it never replaces the branch pin.
            $scope = Announcement::query()
                ->where('is_pinned', true)
                ->whereKeyNot($announcement->getKey())
                ->when(
                    $announcement->recipient_id !== null,
                    fn ($q) => $q->where('recipient_id', $announcement->recipient_id),
                    fn ($q) => $q->whereNull('recipient_id')->when(
                        $announcement->branch_id === null,
                        fn ($q) => $q->whereNull('branch_id'),
                        fn ($q) => $q->where('branch_id', $announcement->branch_id),
                    ),
                );

            // Lock the scope's current pins so two admins pinning at once run one after the other.
            (clone $scope)->lockForUpdate()->pluck('id');
            $scope->update(['is_pinned' => false, 'pinned_at' => null]);

            $announcement->forceFill(['is_pinned' => true, 'pinned_at' => now()])->save();
        });

        // A pin is for members to see: a live post nobody was told about yet is sent now (the job claims it once,
        // so this never sends twice). brain/Decisions/pin-publishes-announcement.md.
        if ($announcement->notified_at === null) {
            NotifyAnnouncementRecipients::dispatch($announcement->getKey());
        }

        return $announcement->fresh();
    }

    /**
     * Admins unpin posts of their branch. The recipient of a private message may also unpin it ("Got it"),
     * which marks their bell notification for it as read too.
     *
     * @throws AuthorizationException
     */
    public function unpin(User $actor, Announcement $announcement): Announcement
    {
        Gate::forUser($actor)->authorize('unpin', $announcement);

        $wasPinned = (bool) $announcement->is_pinned;
        $announcement->forceFill(['is_pinned' => false, 'pinned_at' => null])->save();

        // "Got it" on a pinned private message also clears its bell item; unpinning a post that was not pinned changes nothing.
        if ($wasPinned && $announcement->recipient_id !== null && (int) $announcement->recipient_id === (int) $actor->getKey()) {
            $actor->unreadNotifications()
                ->where('type', AnnouncementPosted::class)
                ->where('data->announcement_id', $announcement->getKey())
                ->update(['read_at' => now()]);
        }

        return $announcement->fresh();
    }

    /**
     * Live pins the viewer may see: the viewer's own private message first, then all-branches, then branch pins (newest first).
     * Nobody sees another member's private pin here (not even the super-admin).
     *
     * @return Collection<int, Announcement>
     */
    public function pinnedFor(?User $viewer): Collection
    {
        if ($viewer === null) {
            return new Collection;
        }

        $query = Announcement::query()->with('branch')->live()->where('is_pinned', true);

        if ($viewer->hasRole('super-admin')) {
            $query->notPrivateToOthers($viewer);
        } else {
            $query->forMember($viewer);
        }

        return $query
            ->orderByRaw('recipient_id is null asc')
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

    /**
     * "Seen by X of Y": how many members were sent this announcement (AnnouncementPosted notifications) and how many opened it.
     * When it was never sent to anyone, Y is the members it is for (Announcement::audience) and X is 0, so the card never says 0 of 0.
     */
    public function seenBy(Announcement $announcement): SeenCount
    {
        return $this->seenByMany(new Collection([$announcement]))[$announcement->getKey()];
    }

    /**
     * seenBy for many announcements in one query (rows are grouped in PHP so it works the same on MySQL and SQLite).
     *
     * @param  Collection<int, Announcement>  $announcements
     * @return array<int, SeenCount> keyed by announcement id; every given id is present (0 of its audience when nothing was sent)
     */
    public function seenByMany(Collection $announcements): array
    {
        $ids = $announcements->map(fn (Announcement $a) => (int) $a->getKey())->unique()->values();
        $counts = $ids->mapWithKeys(fn (int $id) => [$id => ['seen' => 0, 'total' => 0]])->all();

        if ($ids->isNotEmpty()) {
            $rows = DatabaseNotification::query()
                ->where('type', AnnouncementPosted::class)
                ->whereIn('data->announcement_id', $ids->all())
                ->get(['id', 'read_at', 'data']);

            foreach ($rows as $row) {
                $id = (int) ($row->data['announcement_id'] ?? 0);

                if (! isset($counts[$id])) {
                    continue;
                }

                $counts[$id]['total']++;

                if ($row->read_at !== null) {
                    $counts[$id]['seen']++;
                }
            }
        }

        $byId = $announcements->keyBy(fn (Announcement $a) => (int) $a->getKey());

        foreach ($counts as $id => $c) {
            if ($c['total'] === 0) {
                $counts[$id]['total'] = $byId[$id]->audience()->count();
            }
        }

        return array_map(fn (array $c) => new SeenCount(seen: $c['seen'], total: $c['total']), $counts);
    }
}
