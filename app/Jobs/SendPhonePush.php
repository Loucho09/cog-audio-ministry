<?php

namespace App\Jobs;

use App\Services\PhonePush;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Queue\InteractsWithQueue;

/**
 * Sends one bell message to its owner's phones (App\Services\PhonePush). Carries the id only, so a message deleted or read before its turn
 * is not sent. One try: a retry would show the message again on the phones that already got it.
 */
class SendPhonePush implements ShouldQueue
{
    use InteractsWithQueue, Queueable;

    public int $tries = 1;

    /** Five phones at 10 seconds each, and under the queue's retry_after (90). */
    public int $timeout = 60;

    public function __construct(public string $noticeId) {}

    public function handle(PhonePush $push): void
    {
        $notice = DatabaseNotification::query()->with('notifiable')->find($this->noticeId);

        if ($notice !== null) {
            $push->send($notice);
        }
    }
}
