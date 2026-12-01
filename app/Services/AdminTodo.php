<?php

namespace App\Services;

use App\Enums\DutyStatus;
use App\Enums\SwapStatus;
use App\Filament\Resources\Announcements\AnnouncementResource;
use App\Filament\Resources\DutySwaps\DutySwapResource;
use App\Filament\Resources\Equipment\EquipmentItemResource;
use App\Filament\Resources\Events\EventResource;
use App\Filament\Resources\JoinApplications\JoinApplicationResource;
use App\Models\Announcement;
use App\Models\DutyAssignment;
use App\Models\DutySwap;
use App\Models\EquipmentLoan;
use App\Models\Event;
use App\Models\EventDutySlot;
use App\Models\JoinApplication;
use App\Models\User;
use App\Support\TodoItem;
use Illuminate\Support\Collection;

/**
 * "What needs you today?" for one admin. One public method; the admin home only prints the result.
 *
 * Every count starts from the model's visibleTo($admin) scope (BelongsToBranch), so a branch-admin
 * never counts another branch and the super-admin counts all. No branch checks live in this class.
 * Kinds with a zero count are left out.
 */
class AdminTodo
{
    public const WINDOW_DAYS = 14;

    /** @return Collection<int, TodoItem> needs-you cards first, then waiting; fixed order inside each group */
    public function for(User $admin): Collection
    {
        // Fail closed: members, and admins without a branch (unless super-admin), get nothing.
        if (! $admin->isAdminRole() || (! $admin->hasRole('super-admin') && $admin->branch_id === null)) {
            return collect();
        }

        $where = $admin->hasRole('super-admin') ? __('terms.inbox.all_branches') : (string) $admin->branch?->name;
        [$spots, $declined] = $this->seats($admin);

        $cards = [
            ['kind' => 'join-requests', 'lang' => 'join_requests', 'count' => JoinApplication::query()->visibleTo($admin)->pending()->count(), 'tone' => 'needs-you', 'button' => 'see_requests', 'url' => JoinApplicationResource::getUrl('index')],
            ['kind' => 'cover-approvals', 'lang' => 'cover_approvals', 'count' => DutySwap::query()->visibleTo($admin)->live()->where('status', SwapStatus::Claimed->value)->count(), 'tone' => 'needs-you', 'button' => 'approve_covers', 'url' => DutySwapResource::getUrl('index')],
            ['kind' => 'declined-duties', 'lang' => 'declined_duties', 'count' => $declined, 'tone' => 'needs-you', 'button' => 'fill_spots', 'url' => EventResource::getUrl('index')],
            ['kind' => 'empty-spots', 'lang' => 'empty_spots', 'count' => $spots, 'tone' => 'needs-you', 'button' => 'see_spots', 'url' => EventResource::getUrl('index')],
            ['kind' => 'gear-overdue', 'lang' => 'gear_overdue', 'count' => EquipmentLoan::query()->visibleTo($admin)->open()->whereNotNull('due_at')->where('due_at', '<', now())->count(), 'tone' => 'needs-you', 'button' => 'see_gear', 'url' => EquipmentItemResource::getUrl('index')],
            ['kind' => 'announcement-drafts', 'lang' => 'announcement_drafts', 'count' => Announcement::query()->visibleTo($admin)->whereNull('publish_at')->count(), 'tone' => 'waiting', 'button' => 'finish_drafts', 'url' => AnnouncementResource::getUrl('index')],
        ];

        return collect($cards)
            ->filter(fn (array $card) => $card['count'] > 0)
            ->map(fn (array $card) => new TodoItem(
                kind: $card['kind'],
                key: $card['kind'],
                title: trans_choice('terms.inbox.'.$card['lang'].'_title', $card['count'], ['count' => $card['count']]),
                hint: __('terms.inbox.'.$card['lang'].'_hint'),
                tone: $card['tone'],
                status: $card['tone'] === 'waiting' ? __('terms.tone.waiting') : __('terms.tone.needs_you'),
                meta: $where,
                actionLabel: __('terms.inbox.'.$card['button']),
                actionUrl: $card['url'],
            ))
            ->values();
    }

    /**
     * Seats in the next window that are still short, split so no seat shows on both cards:
     * seats a member declined (refill them) and seats nobody ever had (empty spots).
     * Declined is counted per short seat (event + role), never per declined row.
     *
     * @return array{0: int, 1: int} [empty spots, declined seats]
     */
    private function seats(User $admin): array
    {
        $now = now();

        $eventIds = Event::query()->visibleTo($admin)
            ->where('starts_at', '>', $now)->where('starts_at', '<=', $now->copy()->addDays(self::WINDOW_DAYS))
            ->pluck('id');

        if ($eventIds->isEmpty()) {
            return [0, 0];
        }

        $slots = EventDutySlot::query()->whereIn('event_id', $eventIds)->get();

        // Admins never serve, so legacy rows held by an admin do not fill a seat. Guests (no user) stay.
        $rows = DutyAssignment::query()->visibleTo($admin)
            ->where(fn ($q) => $q->whereNull('user_id')
                ->orWhereDoesntHave('user.roles', fn ($r) => $r->whereIn('name', ['branch-admin', 'super-admin'])))
            ->whereIn('event_id', $eventIds)
            ->selectRaw('event_id, duty_role_id, status, count(*) as total')->groupBy('event_id', 'duty_role_id', 'status')->get();

        $key = fn ($row) => $row->event_id.'-'.$row->duty_role_id;
        $declinedBy = $rows->filter(fn ($r) => $r->status === DutyStatus::Declined)->mapWithKeys(fn ($r) => [$key($r) => (int) $r->total]);
        $filledBy = $rows->reject(fn ($r) => in_array($r->status, [DutyStatus::Declined, DutyStatus::Swapped], true))
            ->mapWithKeys(fn ($r) => [$key($r) => (int) $r->total]);

        $spots = 0;
        $declined = 0;

        foreach ($slots as $slot) {
            $k = $key($slot);
            $short = max(0, $slot->quantity - ($filledBy[$k] ?? 0));
            $refill = min($short, $declinedBy[$k] ?? 0);
            $declined += $refill;
            $spots += $short - $refill;
        }

        return [$spots, $declined];
    }
}
