<?php

namespace App\Http\Controllers;

use App\Actions\AdminDashboardData;
use App\Actions\UpcomingServices;
use App\Enums\DutyStatus;
use App\Filament\Resources\DutySwaps\DutySwapResource;
use App\Filament\Resources\Events\EventResource;
use App\Filament\Resources\JoinApplications\JoinApplicationResource;
use App\Models\Announcement;
use App\Models\Branch;
use App\Models\DutyAssignment;
use App\Models\DutySwap;
use App\Models\MemberUnavailability;
use App\Services\AdminTodo;
use App\Services\AnnouncementPins;
use App\Services\DutyRosterService;
use App\Services\DutySwapService;
use App\Services\EquipmentLoanService;
use App\Services\MemberTodo;
use App\Services\TrainingRecordService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(private DutyRosterService $roster, private AdminDashboardData $adminData, private EquipmentLoanService $loans, private TrainingRecordService $training, private MemberTodo $todo, private AdminTodo $adminTodo, private DutySwapService $swaps, private AnnouncementPins $pins) {}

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

        // Admins manage the roster and never serve, so they get their own dashboard.
        if ($user->isAdminRole()) {
            return view('dashboard-admin', [
                'greeting' => $greeting,
                'inbox' => $this->adminTodo->for($user),
                'groups' => $this->adminData->for($user),
                'pinned' => $this->pins->pinnedFor($user),
                'isSuper' => $user->hasRole('super-admin'),
                'borrowed' => $this->loans->openLoansOf($user),
                'links' => [
                    'event' => EventResource::getUrl('create'),
                    'events' => EventResource::getUrl('index'),
                    'applications' => JoinApplicationResource::getUrl('index'),
                    'swaps' => DutySwapResource::getUrl('index'),
                ],
            ]);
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

        // One query: own-branch + all-branch live posts, pinned first then newest.
        $announcements = Announcement::query()->live()->forMember($user)->ordered()->limit(5)->get();

        return view('dashboard', [
            'todo' => $this->todo->for($user),
            'announcements' => $announcements,
            'borrowed' => $this->loans->openLoansOf($user),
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
}
