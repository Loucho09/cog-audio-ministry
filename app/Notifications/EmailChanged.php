<?php

namespace App\Notifications;

use App\Enums\MailChannel;
use App\Notifications\Messages\ConsoleMail;
use App\Support\MailText;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Security notice to the old sign-in email after the new one is confirmed. */
class EmailChanged extends Notification implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public function __construct(public string $name, public string $maskedNewEmail)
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
            ->subject(__('security.mail.email_changed.subject'))
            ->greeting(__('security.mail.hello', ['name' => $this->name]))
            ->line(__('security.mail.email_changed.intro', ['email' => MailText::escape($this->maskedNewEmail)]))
            ->line(__('security.mail.email_changed.not_you'));
    }
}
