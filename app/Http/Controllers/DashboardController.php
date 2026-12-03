<?php

namespace App\Http\Controllers;

use App\Actions\UpcomingServices;
use App\Enums\DutyStatus;
use App\Filament\Pages\Reports;
use App\Filament\Resources\Announcements\AnnouncementResource;
use App\Filament\Resources\DutySwaps\DutySwapResource;
use App\Filament\Resources\Equipment\EquipmentItemResource;
use App\Filament\Resources\Events\EventResource;
use App\Filament\Resources\JoinApplications\JoinApplicationResource;
use App\Filament\Resources\TrainingRecords\TrainingRecordResource;
use App\Filament\Resources\Users\UserResource;
use App\Models\Announcement;
use App\Models\Branch;
use App\Models\DutyAssignment;
use App\Models\DutySwap;
use App\Models\MemberUnavailability;
use App\Models\User;
use App\Services\AdminOverview;
use App\Services\AdminTodo;
use App\Services\AnnouncementPins;
use App\Services\DutyRosterService;
use App\Services\DutySwapService;
use App\Services\EquipmentLoanService;
use App\Services\TrainingRecordService;
use App\Support\MemberHome;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class DashboardController extends Controller
{
    public function __construct(private DutyRosterService $roster, private AdminOverview $overview, private EquipmentLoanService $loans, private TrainingRecordService $training, private MemberHome $home, private AdminTodo $adminTodo, private DutySwapService $swaps, private AnnouncementPins $pins) {}

    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $now = now()->toImmutable()->setTimezone(config('app.timezone'));
        $hour = $now->hour;

        $greeting = match (true) {
            $hour < 12 => 'Good morning',
            $hour < 18 => 'Good afternoon',
            default => 'Good evening',
        };

        // Admins manage the roster and never serve, so they get their own home (branch scoping lives in AdminOverview).
        if ($user->isAdminRole()) {
            return $this->adminHome($request, $user, $now, $greeting);
        }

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

        // Free teammates for "Ask one person", for duties that can still ask for cover (answered or not).
        $coverPeople = $needsReply->concat($upcomingDuties->filter(fn (DutyAssignment $duty) => $duty->status === DutyStatus::Accepted && ! $duty->event->hasStarted()))
            ->mapWithKeys(fn (DutyAssignment $duty) => [$duty->id => $this->swaps->coverCandidates($duty, $user)]);

        $declinedDuties = $duties
            ->filter(fn (DutyAssignment $duty) => $duty->status === DutyStatus::Declined)
            ->values();

        return view('dashboard', [
            'home' => $this->home->for($user),
            'availability' => $availability,
            'duties' => $duties,
            'needsReply' => $needsReply,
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
        ]);
    }

    /** The admin home. Every number comes from AdminOverview / AdminTodo / AnnouncementPins; this only gathers links and labels. */
    private function adminHome(Request $request, User $user, CarbonImmutable $now, string $greeting): View
    {
        $branch = $this->overview->branchFor($user, $request->integer('branch') ?: null);
        $isSuper = $user->hasRole('super-admin');
        $tz = config('app.timezone');

        $pins = $this->pins->pinnedForBranch($user, $branch)->map(function (Announcement $pin) use ($tz) {
            $seen = $this->pins->seenBy($pin);

            return [
                'id' => $pin->id,
                'where' => $pin->branch?->name ? mb_strtoupper($pin->branch->name) : __('terms.home.all_branches_caps'),
                'title' => $pin->title,
                'excerpt' => Str::limit((string) $pin->body, 140),
                'date' => ($pin->pinned_at ?? $pin->publish_at)?->timezone($tz)->format('M d'),
                'seen' => $seen->total === 0 ? null : $seen,
                'editUrl' => AnnouncementResource::getUrl('edit', ['record' => $pin]),
                'unpinUrl' => route('announcements.unpin', $pin),
            ];
        });

        return view('dashboard-admin', [
            'greeting' => $greeting,
            'weekRange' => $now->startOfWeek()->format('M j').' – '.$now->endOfWeek()->format('M j'),
            'branch' => $branch,
            'where' => $branch?->name ?? ($isSuper ? __('terms.inbox.all_branches') : ''),
            'isSuper' => $isSuper,
            'branches' => $isSuper ? Branch::query()->orderBy('name')->get(['id', 'name']) : collect(),
            'inbox' => $this->adminTodo->for($user, $branch),
            'counts' => $this->overview->counts($user, $branch),
            'services' => $this->overview->servicesThisWeek($user, $branch),
            'activity' => $this->overview->recentActivity($user, $branch),
            'pins' => $pins,
            'borrowed' => $this->loans->openLoansOf($user),
            'links' => [
                'board' => route('roster.board', array_filter(['branch' => $branch?->id])),
                'event' => EventResource::getUrl('create'),
                'events' => EventResource::getUrl('index'),
                'announcement' => AnnouncementResource::getUrl('create'),
                'announcements' => AnnouncementResource::getUrl('index'),
                'members' => UserResource::getUrl('index'),
                'applications' => JoinApplicationResource::getUrl('index'),
                'swaps' => DutySwapResource::getUrl('index'),
                'gear' => EquipmentItemResource::getUrl('index'),
                'training' => TrainingRecordResource::getUrl('index'),
                'reports' => Reports::getUrl(),
            ],
        ]);
    }
}
