<?php

namespace App\Services;

use App\Enums\AvailabilityPart;
use App\Enums\DutyStatus;
use App\Models\Announcement;
use App\Models\DutyAssignment;
use App\Models\DutySwap;
use App\Models\EquipmentLoan;
use App\Models\MemberUnavailability;
use App\Models\User;
use App\Notifications\AnnouncementPosted;
use App\Notifications\DutySwapUpdated;
use App\Support\TodoItem;
use Carbon\CarbonInterface;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * "What do I need to do?" for one member. One public method; the member home only prints the result.
 *
 * Reads only that member's own rows (duties, loans, notifications) plus branch-scoped data through the
 * model scopes (swaps via claimableBy, announcements via forMember). "Unread" means the existing
 * database notification has no read_at (no schema change).
 */
class MemberTodo
{
    private const NEXT_DUTY_HOURS = 48;

    private const NOTICE_LIMIT = 20;

    /** Unread notifications loaded once per call to for(). @var Collection<int, DatabaseNotification>|null */
    private ?Collection $notices = null;

    /** @return Collection<int, TodoItem> needs-you first, then waiting, done, info; stable inside each group */
    public function for(User $member): Collection
    {
        $this->notices = null;

        $items = collect()
            ->concat($this->dutyReplies($member))
            ->concat($this->gear($member))
            ->concat($this->coverRequests($member))
            ->concat($this->swapResults($member))
            ->concat($this->announcements($member))
            ->concat($this->nextDuty($member));

        $rank = ['needs-you' => 0, 'waiting' => 1, 'done' => 2, 'info' => 3];

        return $items
            ->values()
            ->map(fn (TodoItem $item, int $i) => [$rank[$item->tone] ?? 9, $i, $item])
            ->sortBy(fn (array $row) => [$row[0], $row[1]])
            ->map(fn (array $row) => $row[2])
            ->values();
    }

    /** @return Collection<int, TodoItem> */
    private function dutyReplies(User $member): Collection
    {
        return $this->duties($member, [DutyStatus::Assigned])
            ->reject(fn (DutyAssignment $duty) => $duty->event->hasStarted())
            ->map(fn (DutyAssignment $duty) => new TodoItem(
                kind: 'duty-reply',
                key: 'duty-reply-'.$duty->id,
                title: $duty->event->name,
                hint: __('terms.todo.duty_reply_hint', ['role' => $duty->dutyRole->name]),
                tone: 'needs-you',
                status: __('terms.duty.assigned'),
                meta: $this->when($duty->event->starts_at).' · '.$duty->event->branch->name,
                actionLabel: __('terms.todo.accept'),
                actionUrl: route('duties.accept', $duty),
                actionMethod: 'post',
                secondaryLabel: __('terms.todo.other_choices'),
                secondaryUrl: route('dashboard').'#reply-heading',
            ))
            ->values();
    }

    /** @return Collection<int, TodoItem> */
    private function gear(User $member): Collection
    {
        return EquipmentLoan::query()
            ->open()
            ->where('user_id', $member->id)
            ->with('item')
            ->orderByRaw('due_at is null')
            ->orderBy('due_at')
            ->orderBy('borrowed_at')
            ->get()
            ->map(function (EquipmentLoan $loan) {
                $overdue = $loan->due_at !== null && $loan->due_at->isPast();

                return new TodoItem(
                    kind: 'gear',
                    key: 'gear-'.$loan->id,
                    title: $loan->item->name,
                    hint: __($overdue ? 'terms.todo.gear_overdue_hint' : 'terms.todo.gear_hint'),
                    tone: $overdue ? 'needs-you' : 'waiting',
                    status: $overdue ? __('terms.todo.overdue') : __('terms.equipment.borrowed'),
                    meta: $loan->due_at
                        ? __('terms.things.bring_back_by').' '.$this->when($loan->due_at)
                        : __('terms.todo.borrowed_since', ['when' => $this->when($loan->borrowed_at)]),
                    actionLabel: __('terms.things.bring_back'),
                    actionUrl: route('equipment.scan', $loan->item),
                );
            })
            ->values();
    }

    /**
     * One card for all open cover requests the member could take (same rules as the claim button).
     *
     * @return Collection<int, TodoItem>
     */
    private function coverRequests(User $member): Collection
    {
        if ($member->branch_id === null) {
            return collect();
        }

        $swaps = DutySwap::query()->claimableBy($member)->with('assignment.event')->get();

        if ($swaps->isEmpty()) {
            return collect();
        }

        $active = DutyAssignment::query()->active()->where('user_id', $member->id)
            ->whereHas('event', fn ($q) => $q->where('ends_at', '>', now()))
            ->with('event')->get();
        $away = MemberUnavailability::query()->where('user_id', $member->id)->upcoming()->get();

        $count = $swaps->filter(function (DutySwap $swap) use ($active, $away) {
            $event = $swap->assignment->event;

            if ($active->contains(fn (DutyAssignment $d) => $d->event->starts_at->lt($event->ends_at) && $d->event->ends_at->gt($event->starts_at))) {
                return false;
            }

            $date = $event->starts_at->copy()->setTimezone(config('app.timezone'))->toDateString();

            return ! $away->contains(fn (MemberUnavailability $a) => $a->date->toDateString() === $date
                && in_array($a->part, [AvailabilityPart::WholeDay, $event->block()], true));
        })->count();

        if ($count === 0) {
            return collect();
        }

        return collect([new TodoItem(
            kind: 'cover-requests',
            key: 'cover-requests',
            title: trans_choice('terms.todo.cover_title', $count, ['count' => $count]),
            hint: __('terms.todo.cover_hint'),
            tone: 'needs-you',
            status: __('terms.tone.needs_you'),
            meta: null,
            actionLabel: __('terms.todo.see_cover'),
            actionUrl: route('dashboard').'#swaps-heading',
        )]);
    }

    /** @return Collection<int, TodoItem> */
    private function swapResults(User $member): Collection
    {
        return $this->unreadNotices($member, DutySwapUpdated::class)
            ->map(function (DatabaseNotification $notice) {
                [$tone, $status] = match ($notice->data['type'] ?? '') {
                    DutySwapUpdated::APPROVED => ['done', __('terms.swap.approved')],
                    DutySwapUpdated::CLAIMED => ['waiting', __('terms.swap.claimed')],
                    default => ['info', __('terms.swap.rejected')],
                };

                return new TodoItem(
                    kind: 'swap-result',
                    key: 'swap-result-'.$notice->id,
                    title: (string) ($notice->data['event_title'] ?? __('terms.things.cover')),
                    hint: isset($notice->data['message']) ? (string) $notice->data['message'] : null,
                    tone: $tone,
                    status: $status,
                    meta: null,
                    actionLabel: __('terms.todo.got_it'),
                    actionUrl: route('notifications.read', $notice->id),
                    actionMethod: 'post',
                );
            })
            ->values();
    }

    /** @return Collection<int, TodoItem> */
    private function announcements(User $member): Collection
    {
        $notices = $this->unreadNotices($member, AnnouncementPosted::class);

        if ($notices->isEmpty()) {
            return collect();
        }

        $live = Announcement::query()->live()->forMember($member)
            ->whereIn('id', $notices->map(fn (DatabaseNotification $n) => (int) ($n->data['announcement_id'] ?? 0))->all())
            ->get()->keyBy('id');

        return $notices
            ->filter(fn (DatabaseNotification $n) => $live->has((int) ($n->data['announcement_id'] ?? 0)))
            ->map(function (DatabaseNotification $n) use ($live) {
                $post = $live->get((int) $n->data['announcement_id']);

                return new TodoItem(
                    kind: 'announcement',
                    key: 'announcement-'.$n->id,
                    title: $post->title,
                    // Body is plain text: Blade escapes it, and it is cut to 140 characters.
                    hint: Str::limit(trim(preg_replace('/\s+/', ' ', (string) $post->body) ?? ''), 140),
                    tone: 'info',
                    status: __('terms.things.announcement'),
                    meta: $post->publish_at?->timezone(config('app.timezone'))->format('M j, Y'),
                    actionLabel: __('terms.todo.got_it'),
                    actionUrl: route('notifications.read', $n->id),
                    actionMethod: 'post',
                );
            })
            ->values();
    }

    /** @return Collection<int, TodoItem> */
    private function nextDuty(User $member): Collection
    {
        return $this->duties($member, [DutyStatus::Accepted])
            ->filter(fn (DutyAssignment $duty) => $duty->event->starts_at->lte(now()->addHours(self::NEXT_DUTY_HOURS)))
            ->map(fn (DutyAssignment $duty) => new TodoItem(
                kind: 'next-duty',
                key: 'next-duty-'.$duty->id,
                title: $duty->event->name,
                hint: __('terms.todo.next_duty_hint', ['role' => $duty->dutyRole->name]),
                tone: 'done',
                status: __('terms.duty.accepted'),
                meta: $this->when($duty->event->starts_at).' · '.$duty->event->branch->name,
                actionLabel: __('terms.todo.see_duties'),
                actionUrl: route('dashboard').'#duties-heading',
            ))
            ->values();
    }

    /**
     * The member's own duties with the given statuses, events not over yet, soonest first.
     *
     * @param  array<int, DutyStatus>  $statuses
     * @return Collection<int, DutyAssignment>
     */
    private function duties(User $member, array $statuses): Collection
    {
        return DutyAssignment::query()
            ->where('user_id', $member->id)
            ->whereIn('status', $statuses)
            ->whereHas('event', fn ($q) => $q->where('ends_at', '>=', now()))
            ->with(['event.branch', 'dutyRole'])
            ->get()
            ->sortBy(fn (DutyAssignment $duty) => $duty->event->starts_at)
            ->values();
    }

    /**
     * Unread notifications of one type. One query per request for both types (the bell budget is 2 queries),
     * filtered in memory afterwards.
     *
     * @return Collection<int, DatabaseNotification>
     */
    private function unreadNotices(User $member, string $type): Collection
    {
        $this->notices ??= $member->unreadNotifications()
            ->whereIn('type', [DutySwapUpdated::class, AnnouncementPosted::class])
            ->latest()
            ->limit(self::NOTICE_LIMIT)
            ->get();

        return $this->notices->where('type', $type)->values();
    }

    private function when(CarbonInterface $at): string
    {
        return $at->copy()->timezone(config('app.timezone'))->format('D, M j · g:i A');
    }
}
