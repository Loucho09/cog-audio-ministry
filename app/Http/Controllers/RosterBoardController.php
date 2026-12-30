<?php

namespace App\Http\Controllers;

use App\Exceptions\RosterRuleViolation;
use App\Exceptions\SpotAlreadyFilled;
use App\Http\Requests\AssignGuestSeatRequest;
use App\Http\Requests\AssignSeatRequest;
use App\Http\Requests\BoardActionRequest;
use App\Models\Branch;
use App\Models\DutyAssignment;
use App\Models\DutyRole;
use App\Models\Event;
use App\Models\User;
use App\Services\AdminHome;
use App\Services\DutyRosterService;
use App\Services\RosterEvents;
use App\Services\WeekBoard;
use App\Support\AdminLinks;
use App\Support\RosterVisitors;
use App\Support\Seat;
use App\Support\WeekView;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class RosterBoardController extends Controller
{
    public function __construct(private WeekBoard $board, private DutyRosterService $roster) {}

    public function index(Request $request, AdminHome $adminHome, RosterEvents $events): View|RedirectResponse
    {
        Gate::authorize('viewAny', Event::class);

        $user = $request->user();

        try {
            $week = $this->board->week(
                $user,
                WeekBoard::mondayOf(is_string($request->query('week')) ? $request->query('week') : null),
                $request->integer('branch') ?: null,
            );
        } catch (RosterRuleViolation $e) {
            return redirect()->route('dashboard')->with('error', $e->getMessage());
        }

        return view('roster.board', [
            'week' => $week,
            'branches' => AdminLinks::switcherBranches($user),
            'picker' => $this->picker($request, $week),
            // Try-a-Sunday: applicants visiting each event (event id => names).
            'visitors' => RosterVisitors::forWeek($week),
            // "Add event" sheet: the branch's services and duty roles, only for admins who may add events.
            'addEvent' => Gate::allows('create', Event::class) ? $events->choices($user, $week->branch) : null,
            // The admin shell (x-admin-nav), Week board marked active. The branch was checked by WeekBoard::week.
            'branch' => $week->branch,
            'links' => AdminLinks::for($week->branch),
            // Same branch choice as /admin: a super-admin who did not pick a branch (?branch) sees the all-branches counts.
            'nav' => $adminHome->nav($user, $user->hasRole('super-admin') && ! $request->integer('branch') ? null : $week->branch, 'board'),
        ]);
    }

    public function assign(AssignSeatRequest $request): RedirectResponse
    {
        $event = Event::query()->findOrFail($request->integer('event_id'));
        Gate::authorize('view', $event);
        $role = DutyRole::query()->findOrFail($request->integer('duty_role_id'));
        $ids = $request->userIds();

        // Only people of the event's branch are looked up: an unknown id and another branch's member get the same
        // answer, so the board never confirms that someone exists elsewhere.
        $members = User::query()->whereIn('id', $ids)->where('branch_id', $event->branch_id)->get()
            ->sortBy(fn (User $u) => array_search($u->id, $ids, true))->values();

        if ($members->count() !== count($ids)) {
            return $this->run($request, fn () => throw new RosterRuleViolation('This person cannot be given duties.'));
        }

        if (count($ids) > 1) {
            return $this->run($request, function () use ($request, $event, $role, $members) {
                $this->roster->assignMany($event, $role, $members, $request->user(), notify: false);

                return trim(__('terms.board.assigned_many', [
                    'names' => $members->pluck('name')->join(', ', ' '.__('terms.board.and').' '),
                    'spot' => $role->name,
                ]).' '.$this->board->trainingWarning($event, $role));
            });
        }

        $member = $members->first();

        $undo = [];

        $response = $this->run($request, function () use ($request, $event, $role, $member, &$undo) {
            // Silent on purpose: "Send to members" tells everyone at once when the week looks right.
            $duty = $this->roster->assign($event, $role, $member, $request->user(), notify: false);
            $undo = ['undo_id' => $duty->id, 'undo_name' => $member->name, 'undo_role' => $role->name];

            return trim(__('terms.board.assigned', ['name' => $member->name, 'spot' => $role->name]).' '.$this->board->trainingWarning($event, $role));
        });

        return $undo === [] ? $response : $response->with($undo);
    }

    public function guest(AssignGuestSeatRequest $request): RedirectResponse
    {
        $event = Event::query()->findOrFail($request->integer('event_id'));
        Gate::authorize('view', $event);
        $role = DutyRole::query()->findOrFail($request->integer('duty_role_id'));

        $undo = [];

        $response = $this->run($request, function () use ($request, $event, $role, &$undo) {
            $duty = $this->roster->assignGuest($event, $role, $request->string('guest_name')->toString(), $request->user());
            $undo = ['undo_id' => $duty->id, 'undo_name' => $duty->guest_name, 'undo_role' => $role->name];

            return __('terms.board.guest_added', ['name' => $duty->guest_name, 'spot' => $role->name]);
        });

        return $undo === [] ? $response : $response->with($undo);
    }

    public function copy(BoardActionRequest $request): RedirectResponse
    {
        Gate::authorize('viewAny', Event::class);

        return $this->run($request, function () use ($request) {
            return $this->board->copyLastWeek($request->user(), $this->branch($request), WeekBoard::mondayOf($request->input('week')))->summary();
        });
    }

    public function undo(BoardActionRequest $request, DutyAssignment $assignment): RedirectResponse
    {
        Gate::authorize('delete', $assignment);

        return $this->run($request, function () use ($request, $assignment) {
            $this->board->undoAssign($request->user(), $assignment);

            return __('terms.board.undone');
        });
    }

    /** Tap a filled seat > Remove, or Change person (then=change: back on the board with the picker open on that seat). */
    public function removeSeat(BoardActionRequest $request, DutyAssignment $assignment): RedirectResponse
    {
        Gate::authorize('delete', $assignment);

        $assignment->loadMissing('user', 'dutyRole');
        $name = $assignment->user?->name ?? (string) $assignment->guest_name;
        $role = $assignment->dutyRole->name;
        $told = $assignment->memberWasTold();
        $pick = $request->input('then') === 'change' ? $assignment->event_id.'-'.$assignment->duty_role_id : null;

        $done = false;

        $response = $this->run($request, function () use ($request, $assignment, $name, $role, $told, &$done) {
            $this->board->removeSeat($request->user(), $assignment);
            $done = true;

            return __($told ? 'roster.seat.removed_told' : 'roster.seat.removed', ['name' => $name, 'role' => $role]);
        });

        if ($pick === null || ! $done) {
            return $response;
        }

        return $response->setTargetUrl(route('roster.board', array_filter([
            'week' => $request->input('week'),
            'branch' => $request->input('branch'),
            'pick' => $pick,
        ])).'#picker');
    }

    public function send(BoardActionRequest $request): RedirectResponse
    {
        Gate::authorize('viewAny', Event::class);

        return $this->run($request, function () use ($request) {
            $count = $this->board->sendToMembers($request->user(), $this->branch($request), WeekBoard::mondayOf($request->input('week')));

            return $count > 0 ? trans_choice('terms.board.sent', $count, ['count' => $count]) : __('terms.board.sent_none');
        });
    }

    private function branch(BoardActionRequest $request): Branch
    {
        return $this->board->branchFor($request->user(), $request->integer('branch') ?: null);
    }

    /** Runs a board action, then returns to the same week and branch with the result message. */
    private function run(BoardActionRequest $request, Closure $action): RedirectResponse
    {
        $back = redirect()->route('roster.board', array_filter([
            'week' => $request->input('week'),
            'branch' => $request->input('branch'),
        ]));

        try {
            return $back->with('status', $action());
        } catch (SpotAlreadyFilled) {
            return $back->with('error', __('terms.board.spot_taken'));
        } catch (RosterRuleViolation $e) {
            return $back->with('error', $e->getMessage());
        } catch (ValidationException $e) {
            return $back->with('error', collect($e->errors())->flatten()->first());
        }
    }

    /**
     * The "Tap an empty spot" row: only for a seat on this board that still needs someone.
     *
     * @return array{event: Event, role: DutyRole, candidates: Collection}|null
     */
    private function picker(Request $request, WeekView $week): ?array
    {
        if (! preg_match('/^(\d+)-(\d+)$/', (string) $request->query('pick'), $m)) {
            return null;
        }

        $seat = $week->cards->flatMap(fn (array $card) => $card['seats'])
            ->first(fn (Seat $s) => $s->needsSomeone() && $s->event->id === (int) $m[1] && $s->role->id === (int) $m[2]);

        if ($seat === null || $seat->event->hasStarted()) {
            return null;
        }

        return [
            'event' => $seat->event,
            'role' => $seat->role,
            'candidates' => $this->board->candidates($request->user(), $seat->event, $seat->role),
        ];
    }
}
