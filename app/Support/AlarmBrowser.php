<?php

namespace App\Support;

use App\Models\User;
use App\Services\DutyAlarm;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;

/**
 * Which browser this is for the duty alarm (App\Services\DutyAlarm holds the phones). The app shares the browser of the phone, so a random id
 * in an encrypted httpOnly cookie lets the server remove the phone at sign-out. Separate from ThisPhone: messages and alarm are independent.
 */
final class AlarmBrowser
{
    public const COOKIE = 'cog_alarm';

    /** Browsers keep a cookie 400 days at most. Every sign-in (also by "remember me") starts it again. */
    private const MINUTES = 400 * 24 * 60;

    public function __construct(private DutyAlarm $alarm) {}

    /** This browser's id, made when it has none. */
    public function remember(): string
    {
        $id = $this->id() ?? Str::random(40);
        Cookie::queue(self::COOKIE, $id, self::MINUTES);

        return $id;
    }

    /** Is the app on this phone connected for this person? */
    public function isConnectedFor(User $user): bool
    {
        return ($id = $this->id()) !== null && $this->alarm->isConnected($user, $id);
    }

    /** Remove this browser's alarm phone, whoever connected it. The cookie goes last: if this fails, the next sign-in or sign-out tries again. */
    public function turnOff(): void
    {
        if (($id = $this->id()) !== null) {
            $this->alarm->turnOffBrowser($id);
            Cookie::queue(Cookie::forget(self::COOKIE));
        }
    }

    /** Remove this browser's alarm phone when someone else connected it. */
    public function keepOnlyFor(User $user): void
    {
        if (($id = $this->id()) !== null) {
            $this->alarm->keepBrowserOnlyFor($user, $id);
            $this->remember();
        }
    }

    private function id(): ?string
    {
        $id = request()->cookie(self::COOKIE);

        return is_string($id) && $id !== '' ? $id : null;
    }
}
