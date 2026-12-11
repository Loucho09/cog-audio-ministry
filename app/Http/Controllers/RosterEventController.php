<?php

namespace App\Http\Controllers;

use App\Http\Requests\BoardActionRequest;
use App\Http\Requests\StoreDutyRoleRequest;
use App\Http\Requests\StoreRosterEventRequest;
use App\Models\DutyRole;
use App\Models\Event;
use App\Services\DutyRoles;
use App\Services\RosterEvents;
use App\Services\WeekBoard;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/** "Add event" sheet on the week board: add an event, undo it, add a missing duty role. Rules live in RosterEvents and DutyRoles. */
class RosterEventController extends Controller
{
    private const UNDO_KEY = 'roster.undoable_event_ids';

    public function __construct(private WeekBoard $board, private RosterEvents $events, private DutyRoles $roles) {}

    public function store(StoreRosterEventRequest $request): RedirectResponse
    {
        Gate::authorize('create', Event::class);

        $branch = $this->board->branchFor($request->user(), $request->integer('branch') ?: null);
        $event = $this->events->create($request->user(), $branch, $request->newEvent());
        // Undo is only for events added from this sheet in this session, not any empty event of the branch.
        $request->session()->put(self::UNDO_KEY, array_slice([...(array) $request->session()->get(self::UNDO_KEY, []), $event->id], -10));

        $regulars = $event->assignments()->count(); // just created, so only its regular volunteers are on it

        $monday = WeekBoard::mondayOf($event->starts_at->timezone(config('app.timezone'))->toDateString());

        return redirect()
            ->route('roster.board', array_filter([
                'week' => $monday->toDateString(),
                'branch' => $request->user()->hasRole('super-admin') ? $branch->id : null,
            ]))
            ->with('status', $regulars > 0
                ? trans_choice('roster.sheet.added_regulars', $regulars, ['name' => $event->name, 'count' => $regulars])
                : __('roster.sheet.added', ['name' => $event->name]))
            ->with(['event_undo_id' => $event->id]);
    }

    public function destroy(BoardActionRequest $request, Event $event): RedirectResponse
    {
        Gate::authorize('create', Event::class);

        $back = redirect()->route('roster.board', array_filter([
            'week' => $request->input('week'),
            'branch' => $request->input('branch'),
        ]));

        $undoable = (array) $request->session()->get(self::UNDO_KEY, []);

        if (! in_array($event->id, $undoable, true)) {
            Gate::authorize('view', $event);

            return $back->with('error', __('roster.sheet.undo_expired'));
        }

        try {
            $this->events->delete($request->user(), $event);
        } catch (ValidationException $e) {
            return $back->with('error', collect($e->errors())->flatten()->first());
        }

        $request->session()->put(self::UNDO_KEY, array_values(array_diff($undoable, [$event->id])));

        return $back->with('status', __('roster.sheet.removed', ['name' => $event->name]));
    }

    public function storeRole(StoreDutyRoleRequest $request): JsonResponse|RedirectResponse
    {
        Gate::authorize('create', DutyRole::class);

        $branch = $this->board->branchFor($request->user(), $request->integer('branch') ?: null);
        $role = $this->roles->addForBranch($request->user(), $branch, $request->string('name')->toString());

        if ($request->expectsJson()) {
            return response()->json(['id' => $role->id, 'name' => $role->name]);
        }

        return back()->with('status', __('roster.sheet.role_added', ['name' => $role->name]));
    }
}
