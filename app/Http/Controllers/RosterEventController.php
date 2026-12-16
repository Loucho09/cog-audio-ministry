<?php

namespace App\Http\Controllers;

use App\Exceptions\RosterRuleViolation;
use App\Http\Requests\BoardActionRequest;
use App\Http\Requests\CreateMonthRequest;
use App\Http\Requests\StoreDutyRoleRequest;
use App\Http\Requests\StoreRosterEventRequest;
use App\Models\DutyRole;
use App\Models\Event;
use App\Services\DutyRoles;
use App\Services\EventGenerator;
use App\Services\RegularVolunteers;
use App\Services\RosterEvents;
use App\Services\WeekBoard;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Events on the week board: add one, undo it, edit it, delete it, create the month's services, add a missing duty role.
 * Rules live in RosterEvents, EventGenerator and DutyRoles. (The old Events page sends people here.)
 */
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

    /** "Edit event" (the add sheet in edit mode). Errors go back to the sheet with the answers, like Add. */
    public function update(StoreRosterEventRequest $request, Event $event): RedirectResponse
    {
        $event = $this->events->update($request->user(), $event, $request->newEvent());

        return redirect()
            ->route('roster.board', $this->weekOf($request, $event))
            ->with('status', __('roster.sheet.saved', ['name' => $event->name]));
    }

    /** "Delete event" in the edit sheet: before it starts, with every duty on it. */
    public function remove(BoardActionRequest $request, Event $event): RedirectResponse
    {
        $back = redirect()->route('roster.board', array_filter([
            'week' => $request->input('week'),
            'branch' => $request->input('branch'),
        ]));

        try {
            $this->events->remove($request->user(), $event);
        } catch (ValidationException $e) {
            return $back->with('error', collect($e->errors())->flatten()->first());
        }

        return $back->with('status', __('roster.sheet.deleted', ['name' => $event->name]));
    }

    /** "Create this month's services": weekly services become events, then regular volunteers fill in (as the old Events page did). */
    public function createMonth(CreateMonthRequest $request): RedirectResponse
    {
        Gate::authorize('create', Event::class);

        $branch = $this->board->branchFor($request->user(), $request->integer('branch') ?: null);
        $tz = config('app.timezone');
        $back = redirect()->route('roster.board', array_filter([
            'week' => $request->input('week'),
            'branch' => $request->user()->hasRole('super-admin') ? $branch->id : null,
        ]));

        try {
            $events = app(EventGenerator::class)->generate(
                $branch,
                CarbonImmutable::parse($request->string('from')->toString(), $tz),
                CarbonImmutable::parse($request->string('to')->toString(), $tz),
            );
        } catch (RosterRuleViolation $e) {
            return $back->with('error', $e->getMessage());
        }

        $title = trans_choice('roster.regulars.created', $events->count(), ['count' => $events->count()]);

        try {
            $lines = app(RegularVolunteers::class)->fill($request->user(), $events, $request->boolean('tell_regulars'))->lines();
        } catch (Throwable $e) {
            report($e); // The services are on the board already; their spots can still be filled by hand.

            return $back->with('status', $title.' '.__('roster.regulars.fill_failed'));
        }

        return $back->with('status', implode(' ', [$title, ...array_slice($lines, 0, 3)]));
    }

    /** @return array<string, int|string> the board week (and branch for a super-admin) that holds $event */
    private function weekOf(BoardActionRequest $request, Event $event): array
    {
        return array_filter([
            'week' => WeekBoard::mondayOf($event->starts_at->timezone(config('app.timezone'))->toDateString())->toDateString(),
            'branch' => $request->user()->hasRole('super-admin') ? $event->branch_id : null,
        ]);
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
