<?php

namespace App\Notifications;

use App\Enums\MailChannel;
use App\Notifications\Messages\ConsoleMail;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use SensitiveParameter;

/**
 * The normal "forgot password" email, sent through the queue (encrypted: it carries a token).
 * $accountEmail is set when the copy goes to the verified recovery email (an on-demand address):
 * the link must still carry the account's sign-in email (brain/Features/recovery-email.md).
 */
class QueuedResetPassword extends ResetPassword implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public function __construct(#[SensitiveParameter] $token, public ?string $accountEmail = null)
    {
        parent::__construct($token);

        $this->afterCommit();
    }

    /** Laravel's own wording (translated in lang/tl.json), in the ministry's email look. */
    protected function buildMailMessage($url)
    {
        $laravel = parent::buildMailMessage($url);
        $mail = ConsoleMail::on(MailChannel::Account)->subject($laravel->subject);

        foreach ($laravel->introLines as $line) {
            $mail->line($line);
        }

        $mail->action($laravel->actionText, $laravel->actionUrl);

        foreach ($laravel->outroLines as $line) {
            $mail->line($line);
        }

        return $mail;
    }

    protected function resetUrl($notifiable)
    {
        if ($this->accountEmail === null || static::$createUrlCallback) {
            return parent::resetUrl($notifiable);
        }

        return url(route('password.reset', ['token' => $this->token, 'email' => $this->accountEmail], false));
    }
}
