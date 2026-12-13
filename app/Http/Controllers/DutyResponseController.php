<?php

namespace App\Http\Controllers;

use App\Enums\DutyStatus;
use App\Exceptions\RosterRuleViolation;
use App\Http\Requests\DeclineDutyRequest;
use App\Models\DutyAssignment;
use App\Services\DutyRosterService;
use App\Support\MemberReturn;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class DutyResponseController extends Controller
{
    public function __construct(private DutyRosterService $roster) {}

    public function accept(Request $request, DutyAssignment $assignment): RedirectResponse
    {
        return $this->answer($request, $assignment, DutyStatus::Accepted, 'Thanks! You accepted this duty.');
    }

    public function decline(DeclineDutyRequest $request, DutyAssignment $assignment): RedirectResponse
    {
        return $this->answer($request, $assignment, DutyStatus::Declined, __('terms.duty_card.declined_done'), $request->validated('reason'));
    }

    private function answer(Request $request, DutyAssignment $assignment, DutyStatus $answer, string $message, ?string $reason = null): RedirectResponse
    {
        Gate::authorize('respond', $assignment);

        try {
            $this->roster->respond($assignment, $request->user(), $answer, $reason);
        } catch (RosterRuleViolation $e) {
            return redirect()->to(MemberReturn::url())->with('error', $e->getMessage());
        }

        return redirect()->to(MemberReturn::url())->with('status', $message);
    }
}
