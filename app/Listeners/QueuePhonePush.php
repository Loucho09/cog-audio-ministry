<?php

namespace App\Listeners;

use App\Jobs\SendPhonePush;
use App\Services\PhonePush;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Notifications\Events\NotificationSent;
use Illuminate\Support\Facades\DB;

/**
 * Every message that goes in the bell is also sent to the person's phones (brain/Features/phone-push.md). New kinds of messages get
 * this by themselves. Nothing here may break or delay the bell or the email that comes after it.
 */
class QueuePhonePush
{
    public function __construct(private PhonePush $push, private Dispatcher $bus) {}

    public function handle(NotificationSent $event): void
    {
        $notice = $event->response;

        if ($event->channel !== 'database' || ! $notice instanceof DatabaseNotification || ! $this->push->ready()) {
            return;
        }

        $job = new SendPhonePush((string) $notice->getKey());

        rescue(fn () => DB::afterCommit(fn () => rescue(fn () => $this->queueIsSync()
            // No queue: send once the page has been answered, so nobody waits for the push service.
            ? $this->bus->dispatchAfterResponse($job)
            : $this->bus->dispatch($job))));
    }

    private function queueIsSync(): bool
    {
        return config('queue.connections.'.config('queue.default').'.driver') === 'sync';
    }
}
