<?php

namespace App\Notifications;

use App\Services\AccountSecurity;
use App\Support\MailText;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Sent to a new recovery email (on demand) with a signed, single-use verify link. Encrypted: it carries the link. */
class VerifyRecoveryEmail extends Notification implements ShouldBeEncrypted, ShouldQueue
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
        return (new MailMessage)
            ->subject(__('security.mail.verify.subject'))
            ->greeting(__('security.mail.hello', ['name' => MailText::escape($this->name)]))
            ->line(__('security.mail.verify.intro'))
            ->action(__('security.mail.verify.action'), $this->url)
            ->line(__('security.mail.verify.expires', ['minutes' => AccountSecurity::LINK_MINUTES]))
            ->line(__('security.mail.verify.ignore'));
    }
}
