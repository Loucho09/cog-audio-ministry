<?php

namespace App\Notifications;

use App\Enums\MailChannel;
use App\Filament\Resources\JoinApplications\JoinApplicationResource;
use App\Models\JoinApplication;
use App\Models\User;
use App\Notifications\Messages\ConsoleMail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class NewJoinApplication extends Notification implements ShouldQueue
{
    use Queueable;

    public bool $deleteWhenMissingModels = true;

    public string $branchName;

    public function __construct(public JoinApplication $application)
    {
        // Matters when dispatched inside a transaction (e.g. a later approve flow): send only after commit.
        $this->afterCommit();

        // Kept as a plain string so each queued job needs no extra branch query.
        $this->branchName = $application->loadMissing('branch')->branch->name;
    }

    /**
     * Queued: an account must still be the super-admin or a branch-admin of the application's branch when it sends
     * (demoted or moved admins get nothing). The shared ministry inbox (anonymous route) always gets its copy.
     */
    public function shouldSend(object $notifiable, string $channel): bool
    {
        if (! $notifiable instanceof User) {
            return true;
        }

        $user = $notifiable->fresh();

        return $user !== null && ($user->hasRole('super-admin')
            || ($user->hasRole('branch-admin') && (int) $user->branch_id === (int) $this->application->branch_id));
    }

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return $notifiable instanceof AnonymousNotifiable ? ['mail'] : ['mail', 'database'];
    }

    /** @return array<string, mixed> Same shape as the duty notifications (type + message) for the bell. */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'join_application',
            'application_id' => $this->application->id,
            'branch_id' => $this->application->branch_id,
            'name' => $this->application->full_name,
            'role' => $this->application->rolesLabel(),
            'message' => "{$this->application->full_name} applied to join {$this->branchName}.",
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $application = $this->application;
        $submitted = $application->created_at?->timezone(config('app.timezone'))->format('M j, Y g:i A');

        return ConsoleMail::on(MailChannel::Applications)
            ->subject('New join application for '.$this->branchName)
            ->title('A new friend wants to serve')
            ->line('Someone has applied to join the '.config('ministry.name').'. Here is a quick summary.')
            ->fact('Name', $application->full_name)
            ->fact('Branch', $this->branchName)
            ->fact('Mobile', $application->contact_number)
            ->fact('Email', $application->email)
            ->fact('Facebook', $application->facebook_url)
            ->fact('Submitted', $submitted)
            ->fact('Wants to serve in', $application->rolesLabel())
            ->fact('Experience', $application->experienceLabel())
            ->fact('Available for', implode(', ', $application->availabilityLabels()))
            ->fact('Wants to visit first', $application->visitLabel())
            ->fact('Message', $application->message)
            ->fact('Heard about us from', $application->heardFromLabel())
            ->fact('Invited by', $application->referrer?->name)
            // Panel passed explicitly: a queue worker has no current panel.
            ->action('Review in the admin panel', JoinApplicationResource::getUrl('view', ['record' => $application], panel: 'admin'))
            ->line('Please review the application when you can. Thank you for your care for our new applicants.');
    }
}
