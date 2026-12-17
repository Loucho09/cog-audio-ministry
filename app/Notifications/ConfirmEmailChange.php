<?php

namespace App\Notifications;

use App\Enums\MailChannel;
use App\Notifications\Messages\ConsoleMail;
use App\Services\AccountSecurity;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Sent to the new sign-in email with a signed, single-use confirm link. Encrypted: it carries the link. */
class ConfirmEmailChange extends Notification implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public function __construct(public string $url, public string $name)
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
            ->subject(__('security.mail.email_confirm.subject'))
            ->greeting(__('security.mail.hello', ['name' => $this->name]))
            ->line(__('security.mail.email_confirm.intro'))
            ->action(__('security.mail.email_confirm.action'), $this->url)
            ->line(__('security.mail.verify.expires', ['minutes' => AccountSecurity::LINK_MINUTES]))
            ->line(__('security.mail.email_confirm.ignore'));
    }
}
