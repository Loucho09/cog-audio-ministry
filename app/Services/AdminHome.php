<?php

namespace App\Services;

use App\Filament\Resources\Announcements\AnnouncementResource;
use App\Models\Announcement;
use App\Models\User;
use App\Support\AdminLinks;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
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

        $pins = $pinned->map(function (Announcement $pin) use ($tz, $seenCounts) {
            $seen = $seenCounts[$pin->id];

            return [
                'id' => $pin->id,
                'where' => $pin->branch?->name ? mb_strtoupper($pin->branch->name) : __('terms.home.all_branches_caps'),
                'global' => $pin->branch_id === null,
                'title' => $pin->title,
                'excerpt' => Str::limit((string) $pin->body, 140),
                'date' => ($pin->pinned_at ?? $pin->publish_at)?->timezone($tz)->format('M d'),
                'seen' => $seen->total === 0 ? null : $seen,
                'editUrl' => AnnouncementResource::getUrl('edit', ['record' => $pin]),
                'unpinUrl' => route('announcements.unpin', $pin),
            ];
        });

        return [
            'greeting' => self::greeting($now),
            'weekRange' => self::weekRange($now),
            'branch' => $branch,
            'where' => $branch?->name ?? ($isSuper ? __('terms.inbox.all_branches') : ''),
            'isSuper' => $isSuper,
            'branches' => AdminLinks::switcherBranches($admin),
            'homeUrl' => $homeUrl,
            // The locked design lists only these four kinds; declined duties and drafts stay off the admin home (2026-12-04).
            'inbox' => $this->todo->for($admin, $branch)->whereIn('kind', self::TODO_KINDS)->values(),
            'counts' => $this->overview->counts($admin, $branch),
            'services' => $this->overview->servicesThisWeek($admin, $branch),
            'activity' => $this->overview->recentActivity($admin, $branch, 3),
            'pins' => $pins,
            'borrowed' => $this->loans->openLoansOf($admin),
            'links' => AdminLinks::for($branch),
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
