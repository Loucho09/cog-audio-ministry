<?php

namespace App\Http\Controllers;

use App\Actions\UpcomingServices;
use App\Enums\DutyStatus;
use App\Models\Branch;
use App\Models\DutyAssignment;
use App\Models\DutySwap;
use App\Models\LessonProgress;
use App\Models\MemberUnavailability;
use App\Models\User;
use App\Services\AdminHome;
use App\Services\DutyRosterService;
use App\Services\DutySwapService;
use App\Services\ServingHistory;
use App\Services\ThankYouNotes;
use App\Services\TrainingCertificates;
use App\Services\TrainingLessons;
use App\Services\TrainingRecordService;
use App\Support\MemberHome;
use App\Support\SetupChecklist;
use App\Support\VolunteerPath;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    /** The member pages in the menu, in menu order (route member.page). */
    public const PAGES = ['duties', 'days-off', 'training', 'announcements', 'invite', 'branch', 'me'];

    public function __construct(private DutyRosterService $roster, private TrainingRecordService $training, private MemberHome $home, private DutySwapService $swaps, private AdminHome $adminHome, private ThankYouNotes $thanks, private ServingHistory $history, private TrainingLessons $lessons, private TrainingCertificates $certificates) {}

    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $now = now()->toImmutable()->setTimezone(config('app.timezone'));
        $greeting = AdminHome::greeting($now);

        // Admins manage the roster and never serve, so they get their own home (branch scoping lives in AdminOverview).
        if ($user->isAdminRole()) {
            return $this->adminHome($request, $user);
        }

        // Basic training banner/card: home only (menu pages don't show it); null for accounts that cannot open /training (same policy), so no link that answers 403.
        $training = $user->can('create', LessonProgress::class) ? $this->lessons->dashboard($user) : null;

        // A revoked certificate hides the member-home certificate link (the training hub still explains it).
        $revoked = $training !== null && (bool) $this->certificates->certificateFor($user)?->isRevoked();

        return view('dashboard', ['training' => $training, 'certificateRevoked' => $revoked] + $this->memberData($user, $now, $greeting) + ['thanksReceived' => $this->thanks->received($user)]);
    }

    /**
     * A member page in the menu (My schedule, Days I can't serve, My training, Announcements, Invite a friend, My branch, Me).
     * Same data as the member home, so every card keeps working as it did there. Admins have their own home.
     */
    public function page(Request $request, string $page): View|RedirectResponse
    {
        $user = $request->user();

        if ($user->isAdminRole()) {
            return redirect()->route('dashboard');
        }

        if ($page === 'days-off' && ! $user->can('create', MemberUnavailability::class)) {
            return redirect()->route('member.page', 'me');
        }

        $now = now()->toImmutable()->setTimezone(config('app.timezone'));

        // Thank-you notes (App\Services\ThankYouNotes): who to thank on My schedule, the Thanks wall on My branch.
        $thanks = match ($page) {
            // My serving history (App\Services\ServingHistory): totals and the services served, 10 more per "Show more" (?served=2).
            'duties' => ['thanksTeammates' => $this->thanks->teammates($user), 'servedTotals' => $this->history->totals($user),
                'served' => $this->history->history($user, $request->integer('served', 1))],
            'branch' => ['thanksWall' => $this->thanks->wall($user)],
            default => [],
        };

        return view('member.page', ['page' => $page] + $thanks + $this->memberData($user, $now, AdminHome::greeting($now)));
    }

    /** Everything the member home and the member pages show. */
    private function memberData(User $user, CarbonImmutable $now, string $greeting): array
    {
        $branch = $user->branch;

        // Own branch first, then the rest by name; one occurrence per service (next week).
        $branches = Branch::query()
            ->with(['services' => fn ($q) => $q->active()->ordered()])
            ->orderBy('name')->get()
            ->sortBy(fn (Branch $b) => $b->id === $user->branch_id ? 0 : 1)
            ->values();

        $serviceGroups = $branches
            ->map(fn (Branch $b) => [
                'branch' => $b,
                'is_own' => $b->id === $user->branch_id,
                'occurrences' => UpcomingServices::fromServices($b->services, 1, $now),
            ])
            ->filter(fn (array $group) => $group['occurrences']->isNotEmpty())
            ->values();

        $duties = DutyAssignment::query()
            ->select('duty_assignments.*')
            ->join('events', 'events.id', '=', 'duty_assignments.event_id')
            ->where('duty_assignments.user_id', $user->id)
            ->whereIn('duty_assignments.status', [DutyStatus::Assigned, DutyStatus::Accepted, DutyStatus::Declined, DutyStatus::SwapRequested])
            ->where('events.ends_at', '>=', now())
            ->with(['event.branch', 'dutyRole', 'swaps' => fn ($q) => $q->live()->with('claimedBy', 'requestedUser')])
            ->orderBy('events.starts_at')
            ->get();

        $unavailability = MemberUnavailability::query()->where('user_id', $user->id)->upcoming()->orderBy('date')->get();

        // The "can this member take it?" rule lives in DutySwapService::coverableBy.
        $openSwaps = $this->swaps->coverableBy($user);

        $claimedSwaps = DutySwap::query()
            ->live()
            ->where('claimed_by', $user->id)
            ->with(['assignment.event', 'assignment.dutyRole', 'offeredBy'])
            ->get()
            ->sortBy(fn (DutySwap $swap) => $swap->assignment->event->starts_at)
            ->values();

        $availability = $user->can('create', MemberUnavailability::class) ? $unavailability : collect();

        // Duties that can still be answered come first, then the rest by what needs attention, then by date.
        $needsReply = $duties
            ->filter(fn (DutyAssignment $duty) => $duty->status === DutyStatus::Assigned && ! $duty->event->hasStarted())
            ->values();

        $needsReplyIds = $needsReply->pluck('id');

        $upcomingDuties = $duties
            ->reject(fn (DutyAssignment $duty) => $duty->status === DutyStatus::Declined || $needsReplyIds->contains($duty->id))
            ->sortBy(fn (DutyAssignment $duty) => [
                match ($duty->status) {
                    DutyStatus::Assigned => 0,
                    DutyStatus::SwapRequested => 1,
                    default => 2,
                },
                $duty->event->starts_at->getTimestamp(),
            ])
            ->values();

        // The soonest duty that is not declined; the other duties to answer are listed beside it.
        $nextDuty = $needsReply->concat($upcomingDuties)
            ->sortBy(fn (DutyAssignment $duty) => $duty->event->starts_at->getTimestamp())
            ->first();

        // Free teammates for "Ask one person", for duties that can still ask for cover (answered or not).
        $coverPeople = $needsReply->concat($upcomingDuties->filter(fn (DutyAssignment $duty) => $duty->status === DutyStatus::Accepted && ! $duty->event->hasStarted()))
            ->mapWithKeys(fn (DutyAssignment $duty) => [$duty->id => $this->swaps->coverCandidates($duty, $user)]);

        $declinedDuties = $duties
            ->filter(fn (DutyAssignment $duty) => $duty->status === DutyStatus::Declined)
            ->values();

        // Setup checklist for a service the member serves today (App\Support\SetupChecklist).
        $checklist = app(SetupChecklist::class);
        $setupDuty = $duties->first(fn (DutyAssignment $duty) => $duty->status !== DutyStatus::Declined && $checklist->isOpen($duty->event));

        return [
            'setupDuty' => $setupDuty,
            // Shown until all three steps are done (App\Support\VolunteerPath).
            'volunteerPath' => VolunteerPath::isDone($user) ? null : VolunteerPath::steps($user),
            'setupChecks' => $setupDuty ? $checklist->checks($setupDuty->event) : collect(),
            'home' => $this->home->for($user),
            'availability' => $availability,
            'duties' => $duties,
            'needsReply' => $needsReply,
            'nextDuty' => $nextDuty,
            'nextNeedsReply' => $nextDuty !== null && $needsReplyIds->contains($nextDuty->id),
            'otherReplies' => $needsReply->reject(fn (DutyAssignment $duty) => $duty->id === $nextDuty?->id)->values(),
            'coverPeople' => $coverPeople,
            'upcomingDuties' => $upcomingDuties,
            'declinedDuties' => $declinedDuties,
            'openSwaps' => $openSwaps,
            'claimedSwaps' => $claimedSwaps,
            'greeting' => $greeting,
            'branch' => $branch,
            'serviceGroups' => $serviceGroups,
            'trainingSkills' => $this->training->currentSkills($user),
            'isAdmin' => $user->hasAdminAccess(),
        ];
    }

    /** The admin home. All view data comes from AdminHome (shared with the /admin home page). */
    private function adminHome(Request $request, User $user): View
    {
        return view('dashboard-admin', $this->adminHome->for(
            $user,
            $request->integer('branch') ?: null,
            fn (?int $branchId) => route('dashboard', array_filter(['branch' => $branchId])),
        ));
    }
}
