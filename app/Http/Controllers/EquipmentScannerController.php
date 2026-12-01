<?php

namespace App\Http\Controllers;

use App\Http\Requests\ScanCodeRequest;
use App\Services\EquipmentLookup;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class EquipmentScannerController extends Controller
{
    public function __construct(private readonly EquipmentLookup $lookup) {}

    public function index(): View
    {
        return view('equipment.scanner');
    }

    public function code(ScanCodeRequest $request): RedirectResponse
    {
        $item = $this->lookup->byShortCode($request->user(), $request->validated('code'));

        if ($item === null) {
            $message = $request->user()->hasRole('super-admin')
                ? 'No item found with that code.'
                : 'No item with that code in your branch.';

            return back()->withInput()->withErrors(['code' => $message]);
        }

        return redirect()->route('equipment.scan', $item);
    }
}
