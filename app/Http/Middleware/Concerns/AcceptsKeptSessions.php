<?php

namespace App\Http\Middleware\Concerns;

use App\Models\User;
use App\Support\KeptSessions;

/** Lets AuthenticateSession also accept devices the user chose to keep signed in (App\Support\KeptSessions). */
trait AcceptsKeptSessions
{
    protected function validatePasswordHash($passwordHash, $storedValue)
    {
        if (parent::validatePasswordHash($passwordHash, $storedValue)) {
            return true;
        }

        $user = $this->guard()->user();

        return $user instanceof User && KeptSessions::accepts($user, $storedValue);
    }
}
