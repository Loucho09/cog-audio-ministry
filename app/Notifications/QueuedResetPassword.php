<?php

namespace App\Notifications;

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

    protected function resetUrl($notifiable)
    {
        if ($this->accountEmail === null || static::$createUrlCallback) {
            return parent::resetUrl($notifiable);
        }

        return url(route('password.reset', ['token' => $this->token, 'email' => $this->accountEmail], false));
    }
}
