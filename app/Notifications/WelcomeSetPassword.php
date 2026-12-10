<?php

namespace App\Notifications;

use App\Enums\MailChannel;
use App\Notifications\Messages\ConsoleMail;
use App\Support\InviteToken;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class WelcomeSetPassword extends Notification implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public function __construct(public string $token)
    {
        // Do not send before the surrounding transaction (e.g. approval) has committed.
        $this->afterCommit();
    }

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $url = url(route('password.reset', [
            'token' => InviteToken::wrap($this->token),
            'email' => $notifiable->getEmailForPasswordReset(),
        ], false));

        return ConsoleMail::on(MailChannel::Account)
            ->subject('Welcome to COG Audio Ministry')
            ->greeting(__('mail_text.hello', ['name' => $notifiable->name]))
            ->title('Welcome to COG Audio Ministry!')
            ->line('We are happy to have you with us. Please set your password to start using your account.')
            ->action('Set your password', $url)
            ->line('This link lasts 3 days. If it expires, ask your admin to send you a new one.')
            ->line('If you were not expecting this email, you can ignore it.');
    }
}
