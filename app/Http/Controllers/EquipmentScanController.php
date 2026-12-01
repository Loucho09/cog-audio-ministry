<?php

namespace App\Http\Controllers;

use App\Enums\ReturnCondition;
use App\Exceptions\Equipment\EquipmentLoanException;
use App\Http\Requests\ReturnEquipmentRequest;
use App\Models\EquipmentItem;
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
}
