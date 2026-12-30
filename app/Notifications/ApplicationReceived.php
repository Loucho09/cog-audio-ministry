<?php

namespace App\Notifications;

use App\Enums\MailChannel;
use App\Models\JoinApplication;
use App\Notifications\Messages\ConsoleMail;
use App\Support\MailText;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

/** "We got your application" to the applicant (brain/Features/applicant-emails.md). Sent once, right after a new save. */
class ApplicationReceived extends Notification implements ShouldQueue
{
    use Queueable;

    public bool $deleteWhenMissingModels = true;

    public function __construct(public JoinApplication $application) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $application = $this->application->loadMissing('branch');
        $first = Str::before((string) $application->full_name, ' ');

        return ConsoleMail::on(MailChannel::Applications)
            ->subject('We got your application')
            ->greeting(__('mail_text.hello', ['name' => $first]))
            ->title('Thank you for wanting to serve!')
            ->line('We received your application to join the '.MailText::escape((string) config('ministry.name')).'. Here is what you sent us.')
            ->fact('Church', $application->branch?->name)
            ->fact('Wants to serve in', $application->rolesLabel())
            ->fact('Mobile', $application->contact_number)
            ->fact('Visit first', $application->visitLabel())
            ->line('A team leader from your church will message you within the week. If you are approved, you will get another email to set up your account.')
            ->line('Until then, you are always welcome to visit the audio booth after a service and say hello.')
            ->line('If you did not apply, you can ignore this email.');
    }
}
