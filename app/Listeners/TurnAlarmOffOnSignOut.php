<?php

namespace App\Listeners;

use App\Support\AlarmBrowser;
use Illuminate\Auth\Events\Logout;

/** Signing out (on the site or in /admin) removes this phone's duty alarm. Trouble here never stops the sign-out or TurnPhoneOffOnSignOut. */
class TurnAlarmOffOnSignOut
{
    public function __construct(private AlarmBrowser $browser) {}

    public function handle(Logout $event): void
    {
        rescue(fn () => $this->browser->turnOff());
    }
}
