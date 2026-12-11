<?php

namespace App\Support;

use NotificationChannels\WebPush\PushSubscription;

/**
 * The only web addresses the server may send a phone message to: https, the default port, no user name, and a push service of
 * Google, Mozilla, Apple or Microsoft. The address comes from the browser, so without this anyone could make the server call any host.
 */
final class PushAddress
{
    private const HOSTS = ['fcm.googleapis.com'];

    /** These and any name under them (web.push.apple.com, wns2-sg2p.notify.windows.com, ...). */
    private const DOMAINS = ['push.services.mozilla.com', 'push.apple.com', 'notify.windows.com'];

    public static function allowed(mixed $address): bool
    {
        // Strict on purpose: a plain lower-case host followed by a path, so there is no room for a port, "user@" or a backslash trick.
        if (! is_string($address)
            || strlen($address) > PushSubscription::ENDPOINT_MAX_LENGTH
            || ! preg_match('#\Ahttps://([a-z0-9-]+(?:\.[a-z0-9-]+)+)/[A-Za-z0-9\-._~:/?%=&+,;@!$()*]+\z#', $address, $match)) {
            return false;
        }

        $host = $match[1];

        foreach (self::DOMAINS as $domain) {
            if ($host === $domain || str_ends_with($host, '.'.$domain)) {
                return true;
            }
        }

        return in_array($host, self::HOSTS, true);
    }
}
