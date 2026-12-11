<?php

use NotificationChannels\WebPush\PushSubscription;

/*
 * Phone messages (brain/Features/phone-push.md, App\Services\PhonePush). Replaces the package's own config.
 * Empty or wrong keys = the whole feature is off and its buttons stay hidden.
 */
return [

    // Create once with `php artisan webpush:vapid --show` and never change them: new keys mean everyone has to turn it on again.
    'vapid' => [
        // A contact for the push services: "mailto:..." or a https address. Empty = APP_URL.
        'subject' => env('VAPID_SUBJECT'),
        'public_key' => env('VAPID_PUBLIC_KEY'),
        'private_key' => env('VAPID_PRIVATE_KEY'),
        'pem_file' => null,
    ],

    'model' => PushSubscription::class,

    'table_name' => 'push_subscriptions',

    // Null = the app's default connection.
    'database_connection' => null,

    // Used by the HTTP client made in AppServiceProvider (the package builds its client without these).
    'client_options' => [
        'timeout' => 10,
        'connect_timeout' => 5,
        'allow_redirects' => false,
    ],

    'automatic_padding' => true,

];
