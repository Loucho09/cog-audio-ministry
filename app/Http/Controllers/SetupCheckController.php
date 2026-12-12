<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Support\SetupChecklist;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Ticks or unticks one item of a service's setup checklist (App\Support\SetupChecklist). */
class SetupCheckController extends Controller
{
    public function __invoke(Request $request, Event $event, SetupChecklist $checklist): RedirectResponse
    {
        $data = $request->validate(['item' => ['required', 'string', Rule::in(SetupChecklist::ITEMS)]]);
        $user = $request->user();

        abort_unless($checklist->canTick($user, $event), 403);

        if (! $checklist->isOpen($event)) {
            return back()->with('error', __('roster.setup.closed'));
        }

        $ticked = $checklist->toggle($event, $data['item'], $user);
        $label = SetupChecklist::labels()[$data['item']];

        return back(fallback: route('dashboard'))->with('status', __($ticked ? 'roster.setup.ticked' : 'roster.setup.unticked', ['item' => $label]));
    }
}
