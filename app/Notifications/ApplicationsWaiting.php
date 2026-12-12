<?php

namespace App\Notifications;

use App\Enums\MailChannel;
use App\Filament\Resources\JoinApplications\JoinApplicationResource;
use App\Models\JoinApplication;
use App\Notifications\Messages\ConsoleMail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** "An application has waited 3 days" nudge to the branch's admins and the super-admin. */
class ApplicationsWaiting extends Notification implements ShouldQueue
{
    use Queueable;

    public bool $deleteWhenMissingModels = true;

    public function __construct(public JoinApplication $application) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'join_application',
            'application_id' => $this->application->id,
            'branch_id' => $this->application->branch_id,
            'name' => $this->application->full_name,
            'message' => "{$this->application->full_name} has waited {$this->days()} days for a reply.",
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $application = $this->application->loadMissing('branch');

        return ConsoleMail::on(MailChannel::Applications)
            ->subject("{$application->full_name} is still waiting for a reply")
            ->title('An applicant is waiting')
            ->line('This application has not been reviewed yet. A quick message helps a new volunteer feel welcome.')
            ->fact('Name', $application->full_name)
            ->fact('Branch', $application->branch?->name)
            ->fact('Waiting', $this->days().' days')
            ->fact('Mobile', $application->contact_number)
            ->fact('Facebook', $application->facebook_url)
            ->action('Review the application', JoinApplicationResource::getUrl('view', ['record' => $application], panel: 'admin'));
    }

    private function days(): int
    {
        return (int) $this->application->created_at?->diffInDays(now());
    }
}
