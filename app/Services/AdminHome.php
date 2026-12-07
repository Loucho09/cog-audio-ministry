<?php

namespace App\Services;

use App\Filament\Pages\Overview;
use App\Filament\Resources\Announcements\AnnouncementResource;
use App\Models\Announcement;
use App\Models\Branch;
use App\Models\User;
use App\Support\AdminLinks;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

/**
 * Everything the admin overview prints, gathered once so /dashboard and the /admin home show the same thing.
 * Numbers come from AdminOverview / AdminTodo / AnnouncementPins; branch scoping stays in AdminOverview::branchFor.
 */
class AdminHome
{
    /** To do kinds shown on the admin home (docs/design/admin-dashboard/reference/DESIGN-LOCK.md). */
    public const TODO_KINDS = ['application', 'cover', 'empty-spots', 'gear'];

    public function __construct(
        private AdminOverview $overview,
        private AdminTodo $todo,
        private AnnouncementPins $pins,
        private EquipmentLoanService $loans,
    ) {}

    /**
     * View data for the overview partials. $homeUrl(?int $branchId): string builds the branch switcher links for the page it sits on.
     *
     * @return array<string, mixed>
     *
     * @throws AuthorizationException for a non-admin, or a branch-admin asking for another branch
     * @throws ModelNotFoundException when the super-admin picks a branch that does not exist
     */
    public function for(User $admin, ?int $branchId, Closure $homeUrl): array
    {
        $branch = $this->overview->branchFor($admin, $branchId);
        $isSuper = $admin->hasRole('super-admin');
        $tz = config('app.timezone');
        $now = now()->toImmutable()->setTimezone($tz);

        $pinned = $this->pins->pinnedForBranch($admin, $branch);
        $seenCounts = $this->pins->seenByMany($pinned);

        $pins = $pinned->map(function (Announcement $pin) use ($tz, $seenCounts, $admin) {
            $seen = $seenCounts[$pin->id];

            return [
                'id' => $pin->id,
                'where' => $pin->branch?->name ? mb_strtoupper($pin->branch->name) : __('terms.home.all_branches_caps'),
                'global' => $pin->branch_id === null,
                'title' => $pin->title,
                'excerpt' => Str::limit((string) $pin->body, 140),
                'date' => ($pin->pinned_at ?? $pin->publish_at)?->timezone($tz)->format('M d'),
                'seen' => $seen,
                // Edit / Unpin only where the policy allows it: a branch admin never manages the all-branches pin.
                'canManage' => Gate::forUser($admin)->allows('pin', $pin),
                'editUrl' => AnnouncementResource::getUrl('edit', ['record' => $pin]),
                'unpinUrl' => route('announcements.unpin', $pin),
            ];
        });

        $inbox = $this->todo->for($admin, $branch)->whereIn('kind', self::TODO_KINDS)->values();
        $counts = $this->overview->counts($admin, $branch);

        return [
            'nav' => $this->shell($admin, $branch, 'overview', $inbox->count(), $counts->applications),
            'greeting' => self::greeting($now),
            'weekRange' => self::weekRange($now),
            'branch' => $branch,
            'where' => $branch?->name ?? ($isSuper ? __('terms.inbox.all_branches') : ''),
            'isSuper' => $isSuper,
            'branches' => AdminLinks::switcherBranches($admin),
            'homeUrl' => $homeUrl,
            // The locked design lists only these four kinds; declined duties and drafts stay off the admin home (2026-12-04).
            'inbox' => $inbox,
            // Duty replies to chase ("No answer yet" / "Can't"), each with Email + Send message. Own card, not part of To do.
            'replies' => $this->todo->replies($admin, $branch),
            'counts' => $counts,
            'services' => $this->overview->servicesThisWeek($admin, $branch),
            'activity' => $this->overview->recentActivity($admin, $branch, 3),
            'pins' => $pins,
            'borrowed' => $this->loans->openLoansOf($admin),
            'links' => AdminLinks::for($branch),
        ];
    }

    /**
     * The admin shell (PC sidebar, tablet rail, phone bottom menu) for any admin page: the /admin home, /dashboard, the week board.
     * $current = the menu item to mark active (overview | board). $branch must already be authorized for $admin
     * (AdminOverview::branchFor, or the week board's own branch check).
     *
     * @return array{current: string, branch: ?Branch, where: string, links: array<string, string>, overviewUrl: string, todoCount: int, applications: int}
     *
     * @throws AuthorizationException for a non-admin
     */
    public function nav(User $admin, ?Branch $branch, string $current = 'overview'): array
    {
        return $this->shell(
            $admin, $branch, $current,
            $this->todoCount($admin, $branch),
            $this->overview->counts($admin, $branch)->applications,
        );
    }

    /** The To do count on the admin home: the Overview badge in the admin menu (App\Support\AdminNavigation). $branch must be authorized. */
    public function todoCount(User $admin, ?Branch $branch): int
    {
        return $this->todo->for($admin, $branch)->whereIn('kind', self::TODO_KINDS)->count();
    }

    private function shell(User $admin, ?Branch $branch, string $current, int $todoCount, int $applications): array
    {
        return [
            'current' => $current,
            'branch' => $branch,
            'where' => $branch?->name ?? ($admin->hasRole('super-admin') ? __('terms.inbox.all_branches') : ''),
            'links' => AdminLinks::for($branch),
            'overviewUrl' => Overview::getUrl(array_filter(['branch' => $admin->hasRole('super-admin') ? $branch?->id : null])),
            'todoCount' => $todoCount,
            'applications' => $applications,
        ];
    }

    /** "Dec 1 – 7" within one month, "Nov 30 – Dec 6" across two. */
    public static function weekRange(CarbonImmutable $now): string
    {
        $start = $now->startOfWeek();
        $end = $now->endOfWeek();

        return $start->format('M j').' – '.($start->month === $end->month ? $end->format('j') : $end->format('M j'));
    }

    /** "Good morning" / "Good afternoon" / "Good evening" (a translation key) for the given local time. */
    public static function greeting(CarbonImmutable $now): string
    {
        return match (true) {
            $now->hour < 12 => 'Good morning',
            $now->hour < 18 => 'Good afternoon',
            default => 'Good evening',
        };
    }
}
