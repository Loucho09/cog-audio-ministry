<?php

namespace App\Support;

use App\Models\User;
use App\Services\PhonePush;
use Illuminate\Support\Facades\Cookie;
use NotificationChannels\WebPush\PushSubscription;

/**
 * Which phone this browser is (App\Services\PhonePush holds all of them). The address is kept in an encrypted httpOnly cookie, so the server
 * can turn this phone off at sign-out without JavaScript, also after "remember me" started a new session.
 */
final class ThisPhone
{
    public const COOKIE = 'cog_phone';

    /** Browsers keep a cookie 400 days at most. Opening the dashboard or settings starts it again. */
    private const MINUTES = 400 * 24 * 60;

    public function __construct(private PhonePush $push) {}

    /** This browser is now the phone with this address. An older address of the same browser is turned off. */
    public function remember(string $endpoint): void
    {
        if ($this->endpoint() !== $endpoint) {
            $this->turnOff();
        }

        Cookie::queue(self::COOKIE, $endpoint, self::MINUTES);
    }

    /** Turn this phone off, whoever turned it on. */
    public function turnOff(): void
    {
        $endpoint = $this->endpoint();

        if ($endpoint === null) {
            return;
        }

        Cookie::queue(Cookie::forget(self::COOKIE));
        $owner = PushSubscription::findByEndpoint($endpoint)?->subscribable;

        if ($owner instanceof User) {
            $this->push->turnOff($owner, $endpoint);
        }
    }

    /** Turn this phone off when it was turned on by someone else. */
    public function keepOnlyFor(User $user): void
    {
        $endpoint = $this->endpoint();

        if ($endpoint !== null && ! PushSubscription::findByEndpoint($endpoint)?->subscribable()->is($user)) {
            $this->turnOff();
        }
    }

    /**
     * A fingerprint (SHA-256) of this phone's address when it is on for this user, else null. The page compares it with what the browser
     * has: a phone the server turned off must not come back by itself.
     */
    public function fingerprint(User $user): ?string
    {
        $endpoint = $this->endpoint();
        $phone = $endpoint === null ? null : PushSubscription::findByEndpoint($endpoint);

        if (! $phone?->subscribable()->is($user)) {
            return null;
        }

        Cookie::queue(self::COOKIE, $endpoint, self::MINUTES);

        return hash('sha256', $endpoint);
    }

    private function endpoint(): ?string
    {
        $endpoint = request()->cookie(self::COOKIE);

        return is_string($endpoint) && $endpoint !== '' ? $endpoint : null;
    }
}
