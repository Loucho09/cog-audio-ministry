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

/** Security notice to the old recovery email (if any) and the sign-in email after a recovery email is confirmed (added or changed). */
class RecoveryEmailChanged extends Notification implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public function __construct(public string $name, public string $maskedNewEmail, public bool $added = false)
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
        $key = $this->added ? 'added' : 'changed';

        return ConsoleMail::on(MailChannel::Account)
            ->subject(__("security.mail.{$key}.subject"))
            ->greeting(__('security.mail.hello', ['name' => $this->name]))
            ->line(__("security.mail.{$key}.intro", ['email' => MailText::escape($this->maskedNewEmail)]))
            ->line(__("security.mail.{$key}.not_you"));
    }
}
