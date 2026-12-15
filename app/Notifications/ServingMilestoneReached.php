<?php

namespace App\Notifications;

use App\Enums\MailChannel;
use App\Notifications\Messages\ConsoleMail;
use App\Services\AccountSettings;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** "Thank you for serving 10 times." Always in-app; email only if the member has not turned duty emails off. */
class ServingMilestoneReached extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $milestone) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return app(AccountSettings::class)->wantsEmail($notifiable, AccountSettings::EMAIL_REMINDERS) ? ['database', 'mail'] : ['database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return ConsoleMail::on(MailChannel::Duty)
            ->subject(__('roster.milestone.subject', ['count' => $this->milestone]))
            ->greeting(__('mail_text.hello', ['name' => $notifiable->name]))
            ->title(__('roster.milestone.title', ['count' => $this->milestone]))
            ->line(__('roster.milestone.body'))
            ->action(__('mail_text.open_dashboard'), route('dashboard'));
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'serving_milestone',
            'milestone' => $this->milestone,
            'message' => __('roster.milestone.message', ['count' => $this->milestone]),
        ];
    }
}
