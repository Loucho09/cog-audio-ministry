<?php

namespace App\Listeners;

use App\Models\User;
use App\Support\ThisPhone;
use Illuminate\Auth\Events\Login;

/**
 * A shared phone: when someone's session ended by itself (no sign-out) and another person signs in, the first person's messages must stop
 * on this phone. The same person signing in again keeps them on.
 */
class TurnOthersPhoneOffOnSignIn
{
    public function __construct(private ThisPhone $phone) {}

    public function handle(Login $event): void
    {
        if ($event->user instanceof User) {
            rescue(fn () => $this->phone->keepOnlyFor($event->user));
        }
    }
}
