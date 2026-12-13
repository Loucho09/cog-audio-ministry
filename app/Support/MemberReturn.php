<?php

namespace App\Support;

use App\Http\Controllers\DashboardController;

/**
 * Where a member form goes back to: the member page it was sent from (My schedule, Days I can't serve, ...),
 * otherwise the member home, as before.
 */
class MemberReturn
{
    public static function url(): string
    {
        $previous = (string) parse_url(url()->previous(), PHP_URL_PATH);

        foreach (DashboardController::PAGES as $page) {
            if ($previous === parse_url(route('member.page', $page), PHP_URL_PATH)) {
                return route('member.page', $page);
            }
        }

        return route('dashboard');
    }
}
