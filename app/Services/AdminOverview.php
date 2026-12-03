<?php

namespace App\Services;

use App\Enums\DutyStatus;
use App\Enums\SwapStatus;
use App\Filament\Resources\Equipment\EquipmentItemResource;
use App\Filament\Resources\JoinApplications\JoinApplicationResource;
use App\Models\Branch;
use App\Models\DutyAssignment;
use App\Models\DutySwap;
use App\Models\EquipmentLoan;
use App\Models\Event;
use App\Models\JoinApplication;
use App\Models\User;
use App\Support\ActivityItem;
use App\Support\OverviewCounts;
use App\Support\Seat;
use App\Support\ServiceFill;
use Carbon\CarbonInterface;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Collection;

/**
 * Read-only numbers for the admin dashboard. The page only prints what this returns.
 *
 * Every query starts from the model's visibleTo($admin) scope, then narrows to $branch when one is chosen,
 * so a branch-admin never sees another branch whatever is passed in. Non-admins are refused (fail closed).
 * The seat rule itself lives in DutyRosterService::seatsBetween.
 */
class AdminOverview
{
    /**
     * This week's seats per admin + branch + week, kept for this object's life. The class is not bound as a
     * singleton, so the container builds a fresh one per request and the memo never leaks across requests.
     *
     * @var array<string, Collection<int, Seat>>
     */
    private array $weekSeatsMemo = [];

    public function __construct(private DutyRosterService $roster) {}

    /**
     * The branch the dashboard looks at: a branch-admin always gets their own; the super-admin gets the chosen one, or null for all.
     *
     * @throws AuthorizationException for a non-admin, or a branch-admin asking for another branch
     * @throws ModelNotFoundException when the super-admin picks a branch that does not exist
     */
    public function branchFor(User $admin, ?int $branchId): ?Branch
    {
        $this->guard($admin);

        if ($admin->hasRole('super-admin')) {
            return $branchId === null ? null : Branch::query()->findOrFail($branchId);
        }

        if ($branchId !== null && (int) $branchId !== (int) $admin->branch_id) {
            throw new AuthorizationException('That branch is not yours.');
        }

        return $admin->branch;
    }

    /** @throws AuthorizationException */
    public function counts(User $admin, ?Branch $branch): OverviewCounts
    {
        $this->guard($admin);

        // Gear out and gear overdue in one query.
        $gear = $this->inBranch(EquipmentLoan::query()->visibleTo($admin)->open(), $branch)
            ->toBase()
            ->selectRaw('count(*) as gear_out, sum(case when due_at is not null and due_at < ? then 1 else 0 end) as gear_overdue', [now()])
            ->first();

        return new OverviewCounts(
            applications: $this->inBranch(JoinApplication::query()->visibleTo($admin)->pending(), $branch)->count(),
            emptySpots: $this->weekSeats($admin, $branch)->filter(fn (Seat $seat) => $seat->needsSomeone())->count(),
            covers: $this->inBranch(DutySwap::query()->visibleTo($admin)->live()->where('status', SwapStatus::Claimed->value), $branch)->count(),
            gearOut: (int) ($gear->gear_out ?? 0),
            gearOverdue: (int) ($gear->gear_overdue ?? 0),
        );
    }

    /**
     * @return Collection<int, ServiceFill> this week's services (Monday to Sunday) in time order
     *
     * @throws AuthorizationException
     */
    public function servicesThisWeek(User $admin, ?Branch $branch): Collection
    {
        $this->guard($admin);

        $monday = WeekBoard::mondayOf();
        $seats = $this->weekSeats($admin, $branch)->groupBy(fn (Seat $seat) => $seat->event->id);

        $events = $this->inBranch(Event::query()->visibleTo($admin), $branch)
            ->where('starts_at', '>=', $monday)->where('starts_at', '<', $monday->addWeek())
            ->orderBy('starts_at')->orderBy('id')
            ->get();

        return $events->map(function (Event $event) use ($seats, $monday) {
            $group = $seats->get($event->id, collect());
            $empty = $group->filter(fn (Seat $seat) => $seat->needsSomeone())->count();

            return new ServiceFill(
                event: $event,
                filled: $group->count() - $empty,
                empty: $empty,
                cover: $group->filter(fn (Seat $seat) => $seat->assignment?->status === DutyStatus::SwapRequested)->count(),
                total: $group->count(),
                url: route('roster.board', ['week' => $monday->toDateString(), 'branch' => $event->branch_id]),
            );
        })->values();
    }

    /**
     * @return Collection<int, ActivityItem> newest first, at most $limit
     *
     * @throws AuthorizationException
     */
    public function recentActivity(User $admin, ?Branch $branch, int $limit = 8): Collection
    {
        $this->guard($admin);

        $limit = max(1, $limit);
        $items = collect();
        $board = route('roster.board');

        $duties = $this->inBranch(DutyAssignment::query()->visibleTo($admin), $branch, 'duty_assignments.branch_id')
            ->whereNotNull('responded_at')->whereNotNull('user_id')
            ->whereIn('status', [DutyStatus::Accepted->value, DutyStatus::Declined->value])
            ->with(['user', 'dutyRole', 'event'])
            ->orderByDesc('responded_at')->limit($limit)->get();

        foreach ($duties as $duty) {
            $yes = $duty->status === DutyStatus::Accepted;
            $items->push($this->item($duty->id, $duty->responded_at, $yes ? 'duty-yes' : 'duty-no', [
                'name' => $this->first($duty->user?->name), 'duty' => $duty->dutyRole?->name, 'event' => $duty->event?->name,
            ], $board));
        }

        $claimed = $this->swaps($admin, $branch)->whereNotNull('claimed_at')->orderByDesc('claimed_at')->limit($limit)->get();

        foreach ($claimed as $swap) {
            $items->push($this->item($swap->id, $swap->claimed_at, 'cover-claimed', [
                'name' => $this->first($swap->claimedBy?->name), 'other' => $this->first($swap->offeredBy?->name),
                'duty' => $swap->assignment?->dutyRole?->name,
            ], $board.'#covers'));
        }

        $approved = $this->swaps($admin, $branch)->where('status', SwapStatus::Approved->value)
            ->whereNotNull('decided_at')->orderByDesc('decided_at')->limit($limit)->get();

        foreach ($approved as $swap) {
            $items->push($this->item($swap->id, $swap->decided_at, 'cover-approved', [
                'name' => $this->first($swap->claimedBy?->name), 'other' => $this->first($swap->offeredBy?->name),
                'duty' => $swap->assignment?->dutyRole?->name,
            ], $board));
        }

        $applications = $this->inBranch(JoinApplication::query()->visibleTo($admin), $branch)
            ->orderByDesc('created_at')->limit($limit)->get();

        foreach ($applications as $application) {
            $items->push($this->item($application->id, $application->created_at, 'applied', ['name' => $this->first($application->full_name)],
                JoinApplicationResource::getUrl('view', ['record' => $application])));
        }

        $gearUrl = EquipmentItemResource::getUrl('index');
        $borrowed = $this->loans($admin, $branch)->whereNotNull('borrowed_at')->orderByDesc('borrowed_at')->limit($limit)->get();

        foreach ($borrowed as $loan) {
            $items->push($this->item($loan->id, $loan->borrowed_at, 'gear-borrowed', ['name' => $this->first($loan->borrower?->name), 'item' => $loan->item?->name], $gearUrl));
        }

        $returned = $this->loans($admin, $branch)->whereNotNull('returned_at')->orderByDesc('returned_at')->limit($limit)->get();

        foreach ($returned as $loan) {
            $items->push($this->item($loan->id, $loan->returned_at, 'gear-returned', ['name' => $this->first($loan->borrower?->name), 'item' => $loan->item?->name], $gearUrl));
        }

        // Stable order: newest first, then kind, then record id, so equal timestamps never shuffle between loads.
        return $items->sort(fn (array $a, array $b) => [$b['item']->at->getTimestamp(), $a['item']->kind, $a['id']]
            <=> [$a['item']->at->getTimestamp(), $b['item']->kind, $b['id']])
            ->take($limit)->pluck('item')->values();
    }

    /** @throws AuthorizationException */
    private function guard(User $admin): void
    {
        if (! $admin->isAdminRole()) {
            throw new AuthorizationException('Only admins can see the overview.');
        }
    }

    private function inBranch(Builder $query, ?Branch $branch, ?string $column = null): Builder
    {
        return $query->when($branch !== null, fn (Builder $q) => $q->where($column ?? $q->getModel()->getTable().'.branch_id', $branch->id));
    }

    /** @return Collection<int, Seat> */
    private function weekSeats(User $admin, ?Branch $branch): Collection
    {
        $monday = WeekBoard::mondayOf();
        $key = $admin->getKey().':'.($branch?->getKey() ?? 'all').':'.$monday->toDateString();

        return $this->weekSeatsMemo[$key] ??= $this->roster->seatsBetween($admin, $monday, $monday->addWeek())
            ->filter(fn (Seat $seat) => $branch === null || (int) $seat->event->branch_id === (int) $branch->id)
            ->values();
    }

    private function swaps(User $admin, ?Branch $branch): Builder
    {
        return $this->inBranch(DutySwap::query()->visibleTo($admin), $branch)->with(['claimedBy', 'offeredBy', 'assignment.dutyRole']);
    }

    private function loans(User $admin, ?Branch $branch): Builder
    {
        return $this->inBranch(EquipmentLoan::query()->visibleTo($admin), $branch)->with(['borrower', 'item']);
    }

    /**
     * @param  array<string, string|null>  $replace
     * @return array{id: int, item: ActivityItem} the item plus its record id, used only to keep the sort stable
     */
    private function item(int $id, CarbonInterface $at, string $kind, array $replace, ?string $url): array
    {
        $replace = array_map(fn ($value) => $value ?? '', $replace);

        return ['id' => $id, 'item' => new ActivityItem($at, $kind, __('terms.overview.'.str_replace('-', '_', $kind), $replace), $url)];
    }

    private function first(?string $name): ?string
    {
        $name = trim((string) $name);

        return $name === '' ? null : preg_split('/\s+/', $name)[0];
    }
}
