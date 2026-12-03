<?php

namespace App\Services;

use App\Enums\SwapStatus;
use App\Filament\Resources\Announcements\AnnouncementResource;
use App\Filament\Resources\JoinApplications\JoinApplicationResource;
use App\Models\Announcement;
use App\Models\Branch;
use App\Models\DutySwap;
use App\Models\EquipmentLoan;
use App\Models\JoinApplication;
use App\Models\User;
use App\Support\Seat;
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
        [$spots, $declined] = $this->seats($admin, $branch);
        $boardUrl = route('roster.board', array_filter(['branch' => $branch?->id]));

        $items = collect();

        foreach ($inBranch(JoinApplication::query()->visibleTo($admin)->pending()->with('branch:id,name'))->orderBy('id')->get() as $app) {
            $items->push(new TodoItem(
                kind: 'application', key: 'application-'.$app->id,
                title: __('terms.inbox.application_title', ['name' => $app->full_name]),
                hint: __('terms.inbox.application_hint', ['when' => $app->created_at?->diffForHumans()]),
                tone: 'needs-you', status: __('terms.tone.needs_you'), meta: $app->branch?->name ?? $where,
                actionLabel: __('terms.inbox.review'), actionUrl: JoinApplicationResource::getUrl('view', ['record' => $app]),
                subjectId: $app->id,
            ));
        }

        $swaps = $inBranch(DutySwap::query()->visibleTo($admin)->live()->where('status', SwapStatus::Claimed->value)
            ->with(['branch:id,name', 'claimedBy:id,name', 'offeredBy:id,name', 'assignment.event']))->orderBy('id')->get();

        foreach ($swaps as $swap) {
            $event = $swap->assignment?->event;
            $start = $event?->starts_at?->copy()->timezone(config('app.timezone'));
            $items->push(new TodoItem(
                kind: 'cover', key: 'cover-'.$swap->id,
                title: __('terms.inbox.cover_title', ['claimer' => $this->first($swap->claimedBy?->name), 'requester' => $this->first($swap->offeredBy?->name)]),
                hint: __('terms.inbox.cover_hint', ['day' => $start?->format('D') ?? '', 'name' => (string) $event?->name, 'time' => $start?->format('g:i A') ?? '']),
                tone: 'needs-you', status: __('terms.tone.needs_you'), meta: $swap->branch?->name ?? $where,
                actionLabel: __('terms.inbox.approve'), actionUrl: route('swaps.approve', $swap), actionMethod: 'post',
                secondaryLabel: __('terms.inbox.open_board'), secondaryUrl: $boardUrl,
                subjectId: $swap->id, startsAt: $start,
            ));
        }

        if ($spots > 0) {
            $items->push($this->group('empty-spots', 'empty_spots', $spots, 'open_board', $boardUrl, $where));
        }

        if ($declined > 0) {
            $items->push($this->group('declined-duties', 'declined_duties', $declined, 'fill_spots', $boardUrl, $where));
        }

        $loans = $inBranch(EquipmentLoan::query()->visibleTo($admin)->open()->whereNotNull('due_at')->where('due_at', '<', now())
            ->with(['item:id,name', 'borrower:id,name', 'branch:id,name']))->orderBy('due_at')->get();

        foreach ($loans as $loan) {
            $items->push(new TodoItem(
                kind: 'gear', key: 'gear-'.$loan->id,
                title: __('terms.inbox.gear_title', ['item' => (string) $loan->item?->name]),
                hint: __('terms.inbox.gear_hint', ['name' => $loan->borrowerFirstName() ?? __('terms.inbox.someone'), 'when' => $loan->borrowed_at?->diffForHumans()]),
                tone: 'needs-you', status: __('terms.tone.needs_you'), meta: $loan->branch?->name ?? $where,
                actionLabel: __('terms.inbox.remind'), actionUrl: route('equipment.loans.remind', $loan), actionMethod: 'post',
                subjectId: $loan->id,
            ));
        }

        $drafts = $inBranch(Announcement::query()->visibleTo($admin)->whereNull('publish_at'))->count();

        if ($drafts > 0) {
            $items->push($this->group('announcement-drafts', 'announcement_drafts', $drafts, 'finish_drafts', AnnouncementResource::getUrl('index'), $where, 'waiting'));
        }

        return $items->values();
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
     * @return array{0: int, 1: int} [empty spots, declined seats]
     */
    private function seats(User $admin, ?Branch $branch): array
    {
        $now = now();
        $seats = $this->roster->seatsBetween($admin, $now, $now->copy()->addDays(self::WINDOW_DAYS))
            ->when($branch !== null, fn ($all) => $all->filter(fn (Seat $seat) => (int) $seat->event->branch_id === $branch->id));

        return [$seats->where('state', Seat::EMPTY)->count(), $seats->where('state', Seat::DECLINED)->count()];
    }
}
