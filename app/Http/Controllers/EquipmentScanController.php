<?php

namespace App\Http\Controllers;

use App\Enums\EquipmentCheckResult;
use App\Enums\ReturnCondition;
use App\Exceptions\Equipment\EquipmentLoanException;
use App\Http\Requests\MarkEquipmentCheckedRequest;
use App\Http\Requests\ReturnEquipmentRequest;
use App\Models\EquipmentItem;
use App\Services\EquipmentChecks;
use App\Services\EquipmentLoanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EquipmentScanController extends Controller
{
    public function __construct(private readonly EquipmentLoanService $loans) {}

    public function show(Request $request, EquipmentItem $item): View
    {
        $item->load(['branch', 'openLoan.borrower:id,name']);

        return view('equipment.scan', [
            'item' => $item,
            'borrowerFirstName' => $item->openLoan?->borrowerFirstName(),
            'state' => $this->loans->stateFor($request->user(), $item),
            'reason' => $this->loans->unavailableReason($request->user(), $item),
            'conditions' => ReturnCondition::cases(),
            // Same-branch admins (and super-admin) may close someone else's loan here.
            'canReturnForOther' => $request->user()->can('update', $item),
            // Weekly check card: admins of the item's branch and the super-admin only.
            'canCheck' => $request->user()->can('check', $item),
            'nextCheckAt' => app(EquipmentChecks::class)->nextCheckAt($item),
        ]);
    }

    public function borrow(Request $request, EquipmentItem $item): RedirectResponse
    {
        try {
            $this->loans->borrow($request->user(), $item);
        } catch (EquipmentLoanException $e) {
            return redirect()->route('equipment.scan', $item)->with('error', $e->getMessage());
        }

        return redirect()->route('equipment.scan', $item)->with('status', 'Borrowed. Please return it when you are done.');
    }

    public function return(ReturnEquipmentRequest $request, EquipmentItem $item): RedirectResponse
    {
        try {
            $this->loans->return(
                $request->user(),
                $item,
                ReturnCondition::from($request->validated('condition')),
                $request->validated('note'),
            );
        } catch (EquipmentLoanException $e) {
            return redirect()->route('equipment.scan', $item)->with('error', $e->getMessage());
        }

        return redirect()->route('equipment.scan', $item)->with('status', 'Returned. Thank you!');
    }

    public function check(MarkEquipmentCheckedRequest $request, EquipmentItem $item, EquipmentChecks $checks): RedirectResponse
    {
        $checks->markChecked($request->user(), $item, EquipmentCheckResult::from($request->validated('result')), $request->validated('note'));

        return redirect()->route('equipment.scan', $item)->with('status', __('gear_checks.saved'));
    }
}
