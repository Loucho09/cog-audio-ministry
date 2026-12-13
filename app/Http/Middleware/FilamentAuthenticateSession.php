<?php

namespace App\Http\Middleware;

use App\Http\Middleware\Concerns\AcceptsKeptSessions;
use Filament\Http\Middleware\AuthenticateSession as Middleware;

/** Bound in place of Filament's AuthenticateSession (AppServiceProvider::register). */
class FilamentAuthenticateSession extends Middleware
{
    use AcceptsKeptSessions;
}
