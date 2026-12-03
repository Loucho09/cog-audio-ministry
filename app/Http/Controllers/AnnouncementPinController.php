<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Services\AnnouncementPins;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AnnouncementPinController extends Controller
{
    public function __construct(private readonly AnnouncementPins $pins) {}

    /** "Unpin" on the admin home. The branch check lives in AnnouncementPins::unpin (policy `pin`). */
    public function destroy(Request $request, Announcement $announcement): RedirectResponse
    {
        $this->pins->unpin($request->user(), $announcement);

        return back()->with('status', __('terms.admin_home.unpinned'));
    }
}
