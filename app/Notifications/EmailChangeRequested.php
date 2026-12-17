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

/** Heads-up to the current sign-in email when someone asks to move the account to a new address. */
class EmailChangeRequested extends Notification implements ShouldBeEncrypted, ShouldQueue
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
            ->subject(__('security.mail.email_requested.subject'))
            ->greeting(__('security.mail.hello', ['name' => $this->name]))
            ->line(__('security.mail.email_requested.intro', ['email' => MailText::escape($this->maskedNewEmail)]))
            ->line(__('security.mail.email_requested.not_you'));
    }
}
