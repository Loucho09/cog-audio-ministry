<?php

namespace App\Notifications;

use App\Enums\MailChannel;
use App\Notifications\Messages\ConsoleMail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Security notice to the sign-in email and the removed address when an admin clears a recovery email. */
class RecoveryEmailRemoved extends Notification implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public function __construct(public string $name)
    {
        $this->afterCommit();
    }

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return ConsoleMail::on(MailChannel::Account)
            ->subject(__('security.mail.removed.subject'))
            ->greeting(__('security.mail.hello', ['name' => $this->name]))
            ->line(__('security.mail.removed.intro'))
            ->line(__('security.mail.removed.not_you'));
    }
}
