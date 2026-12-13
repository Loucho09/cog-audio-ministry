<?php

namespace App\Http\Middleware;

use App\Http\Middleware\Concerns\AcceptsKeptSessions;
use Illuminate\Session\Middleware\AuthenticateSession as Middleware;

/** Bound in place of Laravel's AuthenticateSession (AppServiceProvider::register). */
class AuthenticateSession extends Middleware
{
    use AcceptsKeptSessions;
}
