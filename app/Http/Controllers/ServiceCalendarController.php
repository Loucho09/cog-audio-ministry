<?php

namespace App\Http\Controllers;

use App\Models\Service;
use App\Support\ServiceIcs;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ServiceCalendarController extends Controller
{
    public function __invoke(Request $request, Service $service): Response|RedirectResponse
    {
        abort_unless(ServiceIcs::available($service), 404);

        // Android browsers only ever download an .ics file, so open Google Calendar with the event filled in instead.
        if (str_contains((string) $request->userAgent(), 'Android')) {
            return redirect()->away(ServiceIcs::googleUrl($service))->header('Vary', 'User-Agent');
        }

        return response(ServiceIcs::build($service), 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            // inline: Safari on iPhone shows its own "Add to Calendar" screen; computers still download it.
            'Content-Disposition' => 'inline; filename="'.ServiceIcs::filename($service).'"',
            'Vary' => 'User-Agent',
        ]);
    }
}
