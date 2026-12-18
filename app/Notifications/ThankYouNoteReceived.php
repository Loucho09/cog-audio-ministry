<?php

namespace App\Notifications;

use App\Models\ThankYouNote;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

/** "Ana thanked you" in the member's Alerts (and their phone, through QueuePhonePush). Never email. */
class ThankYouNoteReceived extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public ThankYouNote $note) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'thank_you',
            'note_id' => $this->note->id,
            'message' => __('thanks.alert', ['name' => $this->note->sender->name]),
            'url' => route('member.page', 'branch').'#thanks-heading',
        ];
    }
}
