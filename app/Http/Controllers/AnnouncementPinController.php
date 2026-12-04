<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Services\AnnouncementPins;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AnnouncementPinController extends Controller
{
    public function __construct(private readonly AnnouncementPins $pins) {}

    /**
     * "Unpin" on the admin home, and "Got it" on a member's private message.
     * The checks live in AnnouncementPins::unpin (policy `unpin`).
     */
    public function destroy(Request $request, Announcement $announcement): RedirectResponse
    {
        $this->pins->unpin($request->user(), $announcement);

        $isRecipient = (int) $announcement->recipient_id === (int) $request->user()->id;

        return back()->with('status', $isRecipient ? __('terms.home.private_dismissed') : __('terms.admin_home.unpinned'));
    }
}
