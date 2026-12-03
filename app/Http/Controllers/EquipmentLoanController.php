<?php

namespace App\Http\Controllers;

use App\Models\EquipmentLoan;
use App\Services\EquipmentLoanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class EquipmentLoanController extends Controller
{
    public function __construct(private readonly EquipmentLoanService $loans) {}

    /** "Remind" on an overdue loan. Authorization and the once-a-day rule live in EquipmentLoanService::remind. */
    public function remind(Request $request, EquipmentLoan $loan): RedirectResponse
    {
        $sent = $this->loans->remind($request->user(), $loan);

        return back()->with('status', __($sent ? 'terms.inbox.gear_remind_sent' : 'terms.inbox.gear_remind_already'));
    }
}
