<?php

namespace App\Http\Controllers;

use App\Http\Requests\BoardActionRequest;
use App\Http\Requests\StoreServiceSpotsRequest;
use App\Models\Service;
use App\Services\ServiceSpots;
use App\Services\WeekBoard;
use App\Support\SpotsChange;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/** "Spots" sheet on the empty week board: set the weekly spots of regular services, and undo the last save. Rules live in ServiceSpots. */
class ServiceSpotsController extends Controller
{
    /** Only the last change of this session can be undone, once. */
    private const UNDO_KEY = 'roster.spots_change';

    public function __construct(private WeekBoard $board, private ServiceSpots $spots) {}

    public function store(StoreServiceSpotsRequest $request): RedirectResponse
    {
        Gate::authorize('viewAny', Service::class);

        $branch = $this->board->branchFor($request->user(), $request->integer('branch') ?: null);
        $change = $this->spots->save($request->user(), $branch, $request->integer('service_id'), $request->slots(), $request->alsoFor());
        $request->session()->put(self::UNDO_KEY, $change->toArray());

        $ids = $change->serviceIds();

        return $this->board($request)
            ->withFragment('service-'.$ids[0]) // back at the service just changed
            ->with('spots_saved', $ids)
            ->with('status', match (true) {
                $change->after === [] => __('roster.spots.removed', ['name' => $change->serviceName]),
                count($ids) > 1 => __('roster.spots.saved_many', ['count' => count($ids)]),
                default => __('roster.spots.saved', ['name' => $change->serviceName]),
            });
    }

    public function undo(BoardActionRequest $request): RedirectResponse
    {
        Gate::authorize('viewAny', Service::class);

        $change = $request->session()->pull(self::UNDO_KEY);

        if ($change === null) {
            return $this->board($request)->with('error', __('roster.spots.undo_expired'));
        }

        try {
            $this->spots->undo($request->user(), SpotsChange::fromArray($change));
        } catch (ValidationException $e) {
            return $this->board($request)->with('error', collect($e->errors())->flatten()->first());
        }

        return $this->board($request)->with('status', __('roster.spots.undone'));
    }

    /** The same week and branch. */
    private function board(BoardActionRequest $request): RedirectResponse
    {
        return redirect()->route('roster.board', array_filter([
            'week' => $request->input('week'),
            'branch' => $request->input('branch'),
        ]));
    }
}
