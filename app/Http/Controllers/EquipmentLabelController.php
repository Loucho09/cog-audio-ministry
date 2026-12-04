<?php

namespace App\Http\Controllers;

use App\Filament\Resources\Equipment\EquipmentItemResource;
use App\Models\EquipmentItem;
use App\Support\QrLabel;
use Filament\Notifications\Notification;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;

class EquipmentLabelController extends Controller
{
    public function __invoke(Request $request, QrLabel $qr): View|RedirectResponse
    {
        Gate::authorize('viewAny', EquipmentItem::class);

        $ids = $request->query('ids');
        $request->merge(['ids' => is_array($ids) ? $ids : array_filter(explode(',', (string) $ids), fn ($v) => $v !== '')]);

        $validator = Validator::make($request->only('ids'), [
            'ids' => ['required', 'array', 'min:1', 'max:200'],
            'ids.*' => ['integer', 'min:1'],
        ]);

        // A broken or hand-edited link: go back to the gear list and say what to do, instead of a silent redirect.
        if ($validator->fails()) {
            Notification::make()->warning()->title(__('terms.gear.stickers_pick'))->send();

            return redirect(EquipmentItemResource::getUrl('index'))->withErrors($validator);
        }

        $validated = $validator->validated();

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
