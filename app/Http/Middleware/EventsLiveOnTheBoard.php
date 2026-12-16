<?php

namespace App\Http\Middleware;

use App\Filament\Resources\Events\EventResource;
use App\Models\Event;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The old Admin → Events pages: everything they did (add, edit, delete, who is on duty, create the month's services) is on the
 * week board now, so an old link or bookmark lands there. Create opens the "Add event" sheet; view and edit open the event's
 * week (only an event this admin may see; any other is not found, as before). Set as each Events page's route middleware,
 * after the panel's sign-in check. The page classes stay (not deleted).
 */
class EventsLiveOnTheBoard
{
    public function handle(Request $request, Closure $next): Response
    {
        if (str_ends_with((string) $request->route()?->getName(), '.create')) {
            return redirect()->to(EventResource::addUrl());
        }

        $record = $request->route('record');

        if ($record !== null) {
            // Another branch's event stays hidden, as on the old page.
            $event = Event::query()->visibleTo($request->user())->whereKey($record)->firstOrFail();

            return redirect()->to(EventResource::boardUrl($event));
        }

        return redirect()->route('roster.board');
    }
}
