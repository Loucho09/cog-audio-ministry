<?php

namespace App\Services;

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
            ['join-requests', JoinApplication::query()->visibleTo($admin)->pending()->count(), 'needs-you', 'see_requests', JoinApplicationResource::getUrl('index')],
            ['cover-approvals', DutySwap::query()->visibleTo($admin)->live()->where('status', SwapStatus::Claimed->value)->count(), 'needs-you', 'approve_covers', DutySwapResource::getUrl('index')],
            ['declined-duties', $declined, 'needs-you', 'fill_spots', EventResource::getUrl('index')],
            ['empty-spots', $spots, 'needs-you', 'see_spots', EventResource::getUrl('index')],
            ['gear-overdue', EquipmentLoan::query()->visibleTo($admin)->open()->whereNotNull('due_at')->where('due_at', '<', now())->count(), 'needs-you', 'see_gear', EquipmentItemResource::getUrl('index')],
            ['announcement-drafts', Announcement::query()->visibleTo($admin)->whereNull('publish_at')->count(), 'waiting', 'finish_drafts', AnnouncementResource::getUrl('index')],
        ];

        return collect($cards)
            ->filter(fn (array $card) => $card[1] > 0)
            ->map(fn (array $card) => new TodoItem(
                kind: $card[0],
                key: $card[0],
                title: trans_choice('terms.inbox.'.str_replace('-', '_', $card[0]).'_title', $card[1], ['count' => $card[1]]),
                hint: __('terms.inbox.'.str_replace('-', '_', $card[0]).'_hint'),
                tone: $card[2],
                status: $card[2] === 'waiting' ? __('terms.tone.waiting') : __('terms.tone.needs_you'),
                meta: $where,
                actionLabel: __('terms.inbox.'.$card[3]),
                actionUrl: $card[4],
            ))
            ->values();
    }

    /**
     * Empty seats in the next window, and declined duties on upcoming events whose seat is still short.
     *
     * @return array{0: int, 1: int}
     */
    private function seats(User $admin): array
    {
        $now = now();

        $near = Event::query()->visibleTo($admin)
            ->where('starts_at', '>', $now)->where('starts_at', '<=', $now->copy()->addDays(self::WINDOW_DAYS))
            ->pluck('id');

        $declinedRows = DutyAssignment::query()->visibleTo($admin)->declined()
            ->whereHas('event', fn ($q) => $q->where('starts_at', '>', $now))
            ->get(['id', 'event_id', 'duty_role_id']);

        $eventIds = $near->merge($declinedRows->pluck('event_id'))->unique()->values();

        if ($eventIds->isEmpty()) {
            return [0, 0];
        }

        $slots = EventDutySlot::query()->whereIn('event_id', $eventIds)->get();

        // Admins never serve, so legacy rows held by an admin do not fill a seat. Guests (no user) stay.
        $filled = DutyAssignment::query()->visibleTo($admin)->active()
            ->where(fn ($q) => $q->whereNull('user_id')
                ->orWhereDoesntHave('user.roles', fn ($r) => $r->whereIn('name', ['branch-admin', 'super-admin'])))
            ->whereIn('event_id', $eventIds)
            ->selectRaw('event_id, duty_role_id, count(*) as total')->groupBy('event_id', 'duty_role_id')->get()
            ->mapWithKeys(fn ($row) => [$row->event_id.'-'.$row->duty_role_id => (int) $row->total]);

        $short = fn (EventDutySlot $slot) => max(0, $slot->quantity - ($filled[$slot->event_id.'-'.$slot->duty_role_id] ?? 0));

        $spots = $slots->whereIn('event_id', $near->all())->sum($short);

        $shortKeys = $slots->filter(fn (EventDutySlot $slot) => $short($slot) > 0)
            ->map(fn (EventDutySlot $slot) => $slot->event_id.'-'.$slot->duty_role_id)->flip();

        $declined = $declinedRows->filter(fn ($row) => $shortKeys->has($row->event_id.'-'.$row->duty_role_id))->count();

        return [(int) $spots, $declined];
    }
}
