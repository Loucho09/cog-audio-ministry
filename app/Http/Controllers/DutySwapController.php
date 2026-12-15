<?php

namespace App\Http\Controllers;

use App\Exceptions\RosterRuleViolation;
use App\Http\Requests\AskCoverRequest;
use App\Models\DutyAssignment;
use App\Models\DutySwap;
use App\Models\User;
use App\Services\DutySwapService;
use App\Support\MemberReturn;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class DutySwapController extends Controller
{
    public function __construct(private DutySwapService $swaps) {}

    public function store(Request $request, DutyAssignment $assignment): RedirectResponse
    {
        Gate::authorize('offerSwap', $assignment);

        return $this->run(
            fn () => $this->swaps->offer($assignment, $request->user()),
            'Your request is posted. Your admin will confirm once someone offers to cover.',
        );
    }

    public function ask(AskCoverRequest $request, DutyAssignment $assignment): RedirectResponse
    {
        Gate::authorize('offerSwap', $assignment);

        $target = $request->input('who') === 'one' ? User::query()->findOrFail($request->integer('person')) : null;

        return $this->run(
            fn () => $this->swaps->askForCover($assignment, $request->user(), $target, $request->validated('reason')),
            __('terms.duty_card.cover_sent'),
        );
    }

    public function askEveryone(Request $request, DutySwap $swap): RedirectResponse
    {
        Gate::authorize('cancel', $swap);

        return $this->run(
            fn () => $this->swaps->askEveryoneInstead($swap, $request->user()),
            __('terms.duty_card.cover_sent'),
        );
    }

    public function claim(Request $request, DutySwap $swap): RedirectResponse
    {
        Gate::authorize('claim', $swap);

        return $this->run(
            fn () => $this->swaps->claim($swap, $request->user()),
            'Thanks for stepping in! Waiting for your admin to approve.',
        );
    }

    public function cancel(Request $request, DutySwap $swap): RedirectResponse
    {
        Gate::authorize('cancel', $swap);

        return $this->run(
            fn () => $this->swaps->cancel($swap, $request->user()),
            "Request cancelled. You're still on this duty.",
        );
    }

    private function run(Closure $action, string $message): RedirectResponse
    {
        try {
            $action();
        } catch (RosterRuleViolation $e) {
            return redirect()->to(MemberReturn::url())->with('error', $e->getMessage());
        }

        return redirect()->to(MemberReturn::url())->with('status', $message);
    }
}
