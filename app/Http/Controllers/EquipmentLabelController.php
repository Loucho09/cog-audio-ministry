<?php

namespace App\Http\Controllers;

use App\Models\EquipmentItem;
use App\Support\QrLabel;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class EquipmentLabelController extends Controller
{
    public function __invoke(Request $request, QrLabel $qr): View
    {
        Gate::authorize('viewAny', EquipmentItem::class);

        $ids = $request->query('ids');
        $request->merge(['ids' => is_array($ids) ? $ids : array_filter(explode(',', (string) $ids), fn ($v) => $v !== '')]);

        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:200'],
            'ids.*' => ['integer', 'min:1'],
        ]);

        $items = EquipmentItem::query()
            ->visibleTo($request->user())
            ->with('branch')
            ->whereKey($validated['ids'])
            ->orderBy('name')
            ->get();

        abort_if($items->isEmpty(), 404);

        return view('equipment.labels', [
            'labels' => $items->map(fn (EquipmentItem $item) => [
                'item' => $item,
                'svg' => $qr->svg($item),
                'code' => $qr->shortCode($item),
            ]),
        ]);
    }
}
