<?php

namespace App\Listeners;

use App\Support\ThisPhone;
use Illuminate\Auth\Events\Logout;

/**
 * Signing out turns phone messages off on this phone, on the site and in /admin alike: both fire this event before they end the session.
 * A session that ends by itself does not fire it, so the phone stays on.
 */
class TurnPhoneOffOnSignOut
{
    public function __construct(private ThisPhone $phone) {}

    public function handle(Logout $event): void
    {
        rescue(fn () => $this->phone->turnOff());
    }
}
