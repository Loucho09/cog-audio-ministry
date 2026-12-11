<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Notifications\Notification;
use NotificationChannels\WebPush\PushSubscription;
use NotificationChannels\WebPush\WebPushMessage;

/** One message for one phone, in the shape the webpush channel asks for. Only App\Services\PhonePush uses it. */
final class PhoneMessage extends Notification
{
    public function __construct(private PushSubscription $phone, private WebPushMessage $message) {}

    /** @return Collection<int, PushSubscription> */
    public function routeNotificationFor(): Collection
    {
        return new Collection([$this->phone]);
    }

    public function toWebPush(): WebPushMessage
    {
        return $this->message;
    }
}
