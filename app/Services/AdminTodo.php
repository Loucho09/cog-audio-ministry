<?php

namespace App\Services;

use App\Enums\DutyStatus;
use App\Enums\SwapStatus;
use App\Filament\Resources\Announcements\AnnouncementResource;
use App\Filament\Resources\JoinApplications\JoinApplicationResource;
use App\Models\Announcement;
use App\Models\Branch;
use App\Models\DutyAssignment;
use App\Models\DutySwap;
use App\Models\EquipmentLoan;
use App\Models\Event;
use App\Models\JoinApplication;
use App\Models\User;
use App\Support\AgoLabel;
use App\Support\Seat;
use App\Support\ServiceLabel;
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

    public function __construct(private DutyRosterService $roster) {}

    /**
     * @param  Branch|null  $branch  only this branch (the caller already authorized it, see AdminOverview::branchFor)
     * @return Collection<int, TodoItem> applications, covers, empty spots, declined, gear, drafts (uncapped)
     */
    public function for(User $admin, ?Branch $branch = null): Collection
    {
        // Fail closed: members, and admins without a branch (unless super-admin), get nothing.
        if (! $admin->isAdminRole() || (! $admin->hasRole('super-admin') && $admin->branch_id === null)) {
            return collect();
        }

        $where = $branch?->name ?? ($admin->hasRole('super-admin') ? __('terms.inbox.all_branches') : (string) $admin->branch?->name);
        $inBranch = fn ($query) => $branch === null ? $query : $query->where($query->getModel()->getTable().'.branch_id', $branch->id);
        [$spots, $declined, $emptyEvents] = $this->seats($admin, $branch);
        $boardUrl = route('roster.board', array_filter(['branch' => $branch?->id]));

        $items = collect();

        foreach ($inBranch(JoinApplication::query()->visibleTo($admin)->pending()->with('branch:id,name'))->orderBy('id')->get() as $app) {
            $when = $app->created_at ? AgoLabel::daysAgo($app->created_at) : '';
            $items->push(new TodoItem(
                kind: 'application', key: 'application-'.$app->id,
                title: __('terms.inbox.application_title', ['name' => $app->full_name]),
                hint: __('terms.inbox.application_hint', ['when' => $when]),
                tone: 'needs-you', status: __('terms.tone.needs_you'), meta: $app->branch?->name ?? $where,
                actionLabel: __('terms.inbox.review'), actionUrl: JoinApplicationResource::getUrl('view', ['record' => $app]),
                subjectId: $app->id,
                variants: ['phone' => ['title' => $app->full_name, 'hint' => __('terms.inbox.application_hint_phone', ['when' => $when])]],
            ));
        }

        $swaps = $inBranch(DutySwap::query()->visibleTo($admin)->live()->where('status', SwapStatus::Claimed->value)
            ->with(['branch:id,name', 'claimedBy:id,name', 'offeredBy:id,name', 'assignment.event', 'assignment.dutyRole:id,name']))->orderBy('id')->get();

        foreach ($swaps as $swap) {
            $event = $swap->assignment?->event;
            $start = $event?->starts_at?->copy()->timezone(config('app.timezone'));
            $service = $event?->starts_at ? ServiceLabel::for($event) : '';
            $duty = (string) $swap->assignment?->dutyRole?->name;
            $who = ['claimer' => $this->first($swap->claimedBy?->name), 'requester' => $this->first($swap->offeredBy?->name)];
            $items->push(new TodoItem(
                kind: 'cover', key: 'cover-'.$swap->id,
                title: $this->join([__('terms.inbox.cover_title', $who), $service]),
                hint: $this->join([$duty, $start?->format('g:i A')]),
                tone: 'needs-you', status: __('terms.tone.needs_you'), meta: $swap->branch?->name ?? $where,
                actionLabel: __('terms.inbox.approve'), actionUrl: route('swaps.approve', $swap), actionMethod: 'post',
                secondaryLabel: __('terms.inbox.open_board'), secondaryUrl: $boardUrl,
                subjectId: $swap->id, startsAt: $start,
                variants: [
                    'tablet' => ['title' => __('terms.inbox.cover_title', $who), 'hint' => $this->join([$service, $duty])],
                    'phone' => ['title' => __('terms.inbox.cover_title_phone', $who), 'hint' => $service],
                ],
            ));
        }

        if ($spots > 0) {
            $group = $this->group('empty-spots', 'empty_spots', $spots, 'open_board', $boardUrl, $where);
            $short = trans_choice('terms.inbox.empty_spots_title_short', $spots, ['count' => $spots]);
            $list = fn (string $size) => $this->serviceList($emptyEvents, $size) ?? $group->hint;
            $items->push(new TodoItem(
                kind: $group->kind, key: $group->key, title: $group->title, hint: $list(ServiceLabel::LONG),
                tone: $group->tone, status: $group->status, meta: $group->meta,
                actionLabel: $group->actionLabel, actionUrl: $group->actionUrl,
                variants: [
                    'tablet' => ['title' => $short, 'hint' => $list(ServiceLabel::MEDIUM)],
                    'phone' => ['title' => $short, 'hint' => $list(ServiceLabel::SHORT), 'action' => __('terms.inbox.fill')],
                ],
            ));
        }

        if ($declined > 0) {
            $items->push($this->group('declined-duties', 'declined_duties', $declined, 'fill_spots', $boardUrl, $where));
        }

        $loans = $inBranch(EquipmentLoan::query()->visibleTo($admin)->open()->whereNotNull('due_at')->where('due_at', '<', now())
            ->with(['item:id,name', 'borrower:id,name', 'branch:id,name']))->orderBy('due_at')->get();

        foreach ($loans as $loan) {
            $name = $loan->borrowerFirstName() ?? __('terms.inbox.someone');
            $at = $loan->borrowed_at;
            $items->push(new TodoItem(
                kind: 'gear', key: 'gear-'.$loan->id,
                title: __('terms.inbox.gear_title', ['item' => (string) $loan->item?->name]),
                hint: __('terms.inbox.gear_hint', ['name' => $name, 'when' => $at ? AgoLabel::daysAgo($at) : '']),
                tone: 'needs-you', status: __('terms.tone.needs_you'), meta: $loan->branch?->name ?? $where,
                actionLabel: __('terms.inbox.remind'), actionUrl: route('equipment.loans.remind', $loan), actionMethod: 'post',
                subjectId: $loan->id,
                variants: [
                    'tablet' => ['hint' => $this->join([$name, $at ? AgoLabel::daysAgo($at) : null])],
                    'phone' => ['hint' => $this->join([$name, $at ? AgoLabel::daysShort($at) : null])],
                ],
            ));
        }

        $drafts = $inBranch(Announcement::query()->visibleTo($admin)->whereNull('publish_at'))->count();

        if ($drafts > 0) {
            $items->push($this->group('announcement-drafts', 'announcement_drafts', $drafts, 'finish_drafts', AnnouncementResource::getUrl('index'), $where, 'waiting'));
        }

        return $items->values();
    }

    /**
     * Duty replies to chase in the next WINDOW_DAYS, one row per duty, soonest first:
     * "No answer yet" (the member was told and has not answered) and "Can't" (the member declined).
     * Each row carries the member's email (contact) and a "Send message" link (messageUrl) that opens a
     * prefilled private message. Starts from DutyAssignment::visibleTo($admin), like for().
     *
     * @param  Branch|null  $branch  only this branch (the caller already authorized it, see AdminOverview::branchFor)
     * @return Collection<int, TodoItem> kinds duty-waiting, duty-declined
     */
    public function replies(User $admin, ?Branch $branch = null): Collection
    {
        if (! $admin->isAdminRole() || (! $admin->hasRole('super-admin') && $admin->branch_id === null)) {
            return collect();
        }

        $tz = config('app.timezone');

        $duties = DutyAssignment::query()->visibleTo($admin)
            ->when($branch !== null, fn ($q) => $q->where('duty_assignments.branch_id', $branch->id))
            ->whereNotNull('user_id')
            ->where(fn ($q) => $q
                ->where(fn ($w) => $w->where('status', DutyStatus::Assigned->value)->whereNotNull('notified_at'))
                ->orWhere('status', DutyStatus::Declined->value))
            ->whereHas('event', fn ($q) => $q->where('starts_at', '>', now())->where('starts_at', '<=', now()->addDays(self::WINDOW_DAYS)))
            ->with(['user:id,name,email', 'dutyRole:id,name', 'event.branch:id,name'])
            ->get()
            ->sortBy(fn (DutyAssignment $d) => [$d->event->starts_at->getTimestamp(), $d->id]);

        return $duties->map(function (DutyAssignment $duty) use ($tz) {
            $waiting = $duty->status === DutyStatus::Assigned;
            $start = $duty->event->starts_at->copy()->timezone($tz);
            $name = (string) $duty->user?->name;
            $role = (string) $duty->dutyRole?->name;
            $messageUrl = AnnouncementResource::getUrl('create', ['recipient' => $duty->user_id, 'assignment' => $duty->id]);

            return new TodoItem(
                kind: $waiting ? 'duty-waiting' : 'duty-declined',
                key: 'duty-reply-'.$duty->id,
                title: $this->join([$name, $role]),
                hint: $this->join([$start->format('D, M j'), $duty->event->name, $start->format('g:i A')]),
                tone: $waiting ? 'waiting' : 'needs-you',
                status: $waiting ? __('terms.inbox.no_answer') : __('terms.inbox.cant'),
                meta: $duty->event->branch?->name,
                actionLabel: __('terms.inbox.send_message'),
                actionUrl: $messageUrl,
                subjectId: $duty->id,
                startsAt: $start,
                variants: ['phone' => ['title' => $this->join([$this->first($name), $role]), 'hint' => $this->join([$start->format('D M j'), $start->format('g:i A')])]],
                contact: $duty->user?->email,
                messageUrl: $messageUrl,
            );
        })->values();
    }

    private function group(string $kind, string $lang, int $count, string $button, string $url, string $where, string $tone = 'needs-you'): TodoItem
    {
        return new TodoItem(
            kind: $kind,
            key: $kind,
            title: trans_choice('terms.inbox.'.$lang.'_title', $count, ['count' => $count]),
            hint: __('terms.inbox.'.$lang.'_hint'),
            tone: $tone,
            status: $tone === 'waiting' ? __('terms.tone.waiting') : __('terms.tone.needs_you'),
            meta: $where,
            actionLabel: __('terms.inbox.'.$button),
            actionUrl: $url,
        );
    }

    /** "a · b", leaving out empty parts. */
    private function join(array $parts): string
    {
        return implode(' · ', array_filter(array_map(fn ($part) => trim((string) $part), $parts), fn (string $part) => $part !== ''));
    }

    /**
     * "Sat Empowered Night · Sun 11:30 AM": the first 2 services that still have an empty seat (design lock).
     *
     * @param  Collection<int, Event>  $events
     */
    private function serviceList(Collection $events, string $size): ?string
    {
        if ($events->isEmpty()) {
            return null;
        }

        return $this->join($events->take(2)->map(fn ($event) => ServiceLabel::for($event, $size))->all());
    }

    private function first(?string $name): string
    {
        $name = trim((string) $name);

        return $name === '' ? __('terms.inbox.someone') : preg_split('/\s+/', $name)[0];
    }

    /**
     * Seats in the next WINDOW_DAYS that still need someone, split so no seat shows on both cards:
     * seats a member declined (refill them) and seats nobody ever had (empty spots).
     * The "Empty spots" number box (AdminOverview) counts this week only; this list looks two weeks ahead for planning.
     * The seat rule itself lives in DutyRosterService::seatsBetween.
     *
     * @return array{0: int, 1: int, 2: Collection<int, Event>} [empty spots, declined seats, events with an empty spot in time order]
     */
    private function seats(User $admin, ?Branch $branch): array
    {
        $now = now();
        $seats = $this->roster->seatsBetween($admin, $now, $now->copy()->addDays(self::WINDOW_DAYS))
            ->when($branch !== null, fn ($all) => $all->filter(fn (Seat $seat) => (int) $seat->event->branch_id === $branch->id));

        $empty = $seats->where('state', Seat::EMPTY);
        $events = $empty->map(fn (Seat $seat) => $seat->event)->unique('id')->sortBy(fn ($event) => $event->starts_at->getTimestamp())->values();

        return [$empty->count(), $seats->where('state', Seat::DECLINED)->count(), $events];
    }
}
