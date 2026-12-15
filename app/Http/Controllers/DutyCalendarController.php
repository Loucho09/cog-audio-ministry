<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\DutyCalendar;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class DutyCalendarController extends Controller
{
    /** Public feed: the token is the only key, so an unknown token is a plain 404. */
    public function show(string $token): Response
    {
        $user = User::query()->where('calendar_token', $token)->first();

        abort_if($user === null, 404);

        return response(DutyCalendar::build($user), 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'inline; filename="my-duties.ics"',
            'Cache-Control' => 'private, max-age=900',
            'X-Robots-Tag' => 'noindex',
        ]);
    }

    /** "Make a new link": the old link stops working at once. */
    public function reset(Request $request): RedirectResponse
    {
        DutyCalendar::reset($request->user());

        return redirect()->to(route('member.page', 'duties').'#duties-heading')->with('status', __('roster.calendar.reset_done'));
    }
}
