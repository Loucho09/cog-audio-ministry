<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreThankYouNoteRequest;
use App\Models\Event;
use App\Models\ThankYouNote;
use App\Models\User;
use App\Services\ThankYouNotes;
use App\Support\MemberReturn;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** "Say thanks" form, and hide / delete on the Thanks wall. Rules: App\Services\ThankYouNotes, ThankYouNotePolicy. */
class ThankYouNoteController extends Controller
{
    public function __construct(private ThankYouNotes $notes) {}

    public function create(Request $request): View
    {
        $recipient = User::findOrFail($request->integer('to'));
        Gate::authorize('create', [ThankYouNote::class, $recipient]);

        $events = $this->notes->sharedEvents($request->user(), $recipient);

        return view('thanks.create', [
            'recipient' => $recipient,
            'event' => $events->firstWhere('id', $request->integer('event')) ?? $events->first(),
        ]);
    }

    public function store(StoreThankYouNoteRequest $request): RedirectResponse
    {
        $recipient = $request->recipient();
        $event = $request->filled('event') ? Event::find($request->integer('event')) : null;

        $this->notes->send($request->user(), $recipient, $request->validated('body'), $event);

        return redirect()->route('member.page', 'branch')->with('status', __('thanks.sent', ['name' => $recipient->name]));
    }

    public function hide(ThankYouNote $note): RedirectResponse
    {
        Gate::authorize('hide', $note);
        $this->notes->hide($note, request()->user());

        return redirect()->to(MemberReturn::url())->with('status', __('thanks.hidden'));
    }

    public function destroy(ThankYouNote $note): RedirectResponse
    {
        Gate::authorize('delete', $note);
        $note->delete();

        return redirect()->to(MemberReturn::url())->with('status', __('thanks.deleted'));
    }
}
