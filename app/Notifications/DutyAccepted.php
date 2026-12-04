<?php

namespace App\Notifications;

use App\Models\DutyAssignment;
use App\Services\AccountSettings;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells the branch admins that a member accepted a duty, so they know who is confirmed.
 * Same rule as DutyDeclined: always in-app; email only if the admin has not turned duty emails off.
 */
class DutyAccepted extends Notification implements ShouldQueue
{
    use Queueable;

    public $deleteWhenMissingModels = true;

    public function __construct(public DutyAssignment $assignment)
    {
        $this->afterCommit();
    }

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return app(AccountSettings::class)->wantsEmail($notifiable, AccountSettings::EMAIL_DUTY) ? ['database', 'mail'] : ['database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        // Email in the recipient's language (the sender sets it from User::preferredLocale).
        $d = $this->details(app()->getLocale());

        return (new MailMessage)
            ->subject(__('mail_text.accepted.subject', ['who' => $d['who'], 'role' => $d['role']]))
            ->greeting(__('mail_text.hello', ['name' => $notifiable->name]))
            ->line($d['message'])
            ->line(__('mail_text.duty', ['value' => $d['role']]))
            ->line(__('mail_text.event', ['value' => $d['event']]))
            ->line(__('mail_text.when', ['value' => $d['when']]))
            ->action(__('mail_text.accepted.action'), $d['url']);
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        $d = $this->details();

        return [
            'type' => 'duty_accepted',
            'assignment_id' => $this->assignment->id,
            'event_id' => $this->assignment->event_id,
            'role' => $d['role'],
            'event_title' => $d['event'],
            'starts_at' => $d['starts_at'],
            'status' => 'Accepted',
            'url' => $d['url'],
            'message' => $d['message'],
        ];
    }

    /** @return array<string, string> */
    private function details(string $locale = 'en'): array
    {
        // In-app messages are stored in English; the email passes the recipient's language.
        $assignment = $this->assignment->loadMissing('event', 'dutyRole', 'user');
        $start = $assignment->event->starts_at->copy()->timezone(config('app.timezone'));
        $role = $assignment->dutyRole->name;
        $who = $assignment->user?->name ?? __('mail_text.declined.someone', [], $locale);
        $when = $start->format('l, F j, Y \a\t g:i A');

        return [
            'who' => $who,
            'role' => $role,
            'event' => $assignment->event->name,
            'when' => $when,
            'starts_at' => $start->toIso8601String(),
            'message' => __('mail_text.accepted.message', ['who' => $who, 'role' => $role, 'event' => $assignment->event->name], $locale),
            'url' => route('roster.board', ['week' => $start->copy()->startOfWeek()->toDateString(), 'branch' => $assignment->branch_id]),
        ];
    }
}
