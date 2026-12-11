<?php

namespace App\Listeners;

use App\Models\User;
use App\Support\AlarmBrowser;
use Illuminate\Auth\Events\Login;

/** A shared phone: when another person signs in, the alarm of the one before goes. The same person signing in again keeps it. */
class TurnOthersAlarmOffOnSignIn
{
    public function __construct(private AlarmBrowser $browser) {}

    public function handle(Login $event): void
    {
        if ($event->user instanceof User) {
            rescue(fn () => $this->browser->keepOnlyFor($event->user));
        }
    }
}
