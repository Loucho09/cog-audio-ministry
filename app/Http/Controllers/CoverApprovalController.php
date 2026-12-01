<?php

namespace App\Http\Controllers;

use App\Exceptions\RosterRuleViolation;
use App\Models\DutySwap;
use App\Services\DutySwapService;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** "Approve" / "Not this time" on a cover that a teammate said yes to. The rules are DutySwapService::approve / reject. */
class CoverApprovalController extends Controller
{
    public function __construct(private DutySwapService $swaps) {}

    public function approve(Request $request, DutySwap $swap): RedirectResponse
    {
        Gate::authorize('decide', $swap);

        return $this->run($request, function () use ($request, $swap) {
            $swap->loadMissing('claimedBy');
            $this->swaps->approve($swap, $request->user());

            return __('terms.board.cover_approved', ['name' => $swap->claimedBy?->name ?? '']);
        });
    }

    public function reject(Request $request, DutySwap $swap): RedirectResponse
    {
        Gate::authorize('decide', $swap);

        return $this->run($request, function () use ($request, $swap) {
            $swap->loadMissing('offeredBy');
            $this->swaps->reject($swap, $request->user());

            return __('terms.board.cover_rejected', ['name' => $swap->offeredBy?->name ?? '']);
        });
    }

    /** Back to the week board (same branch for the super-admin) with the result or the rule message. */
    private function run(Request $request, Closure $action): RedirectResponse
    {
        $back = redirect()->route('roster.board', array_filter(['branch' => $request->integer('branch') ?: null]));

        try {
            return $back->with('status', $action());
        } catch (RosterRuleViolation $e) {
            return $back->with('error', $e->getMessage());
        }
    }
}
