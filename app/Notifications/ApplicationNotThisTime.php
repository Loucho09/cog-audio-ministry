<?php

namespace App\Notifications;

use App\Enums\MailChannel;
use App\Models\JoinApplication;
use App\Notifications\Messages\ConsoleMail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

/** The kind "not this time" note, sent only when the reviewer leaves "Send a kind note" on (brain/Features/applicant-emails.md). */
class ApplicationNotThisTime extends Notification implements ShouldQueue
{
    use Queueable;

    public bool $deleteWhenMissingModels = true;

    public function __construct(public JoinApplication $application)
    {
        // Sent only once the rejection has been saved.
        $this->afterCommit();
    }

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $first = Str::before((string) $this->application->full_name, ' ');

        return ConsoleMail::on(MailChannel::Applications)
            ->subject('About your application to the audio team')
            ->greeting(__('mail_text.hello', ['name' => $first]))
            ->title('Thank you for your heart to serve')
            ->line('We read your application to join the audio team, and we are grateful you offered your time.')
            ->line('We can not add you to the team right now. This is not the end: you are always welcome to visit the audio booth after a service, watch how we work, and apply again later.')
            ->line('We are praying for you, and we hope to see you at church soon.');
    }
}
