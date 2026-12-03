<?php

namespace App\Notifications;

use App\Models\DutyAssignment;
use App\Services\AccountSettings;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells the branch admins that a member said "I can't" to a duty, so they can find someone.
 * The reason is only in the message (no database column): one of the DutyRosterService::DECLINE_REASONS keys, or none.
 * Always in-app; email only if the admin has not turned it off.
 */
class DutyDeclined extends Notification implements ShouldQueue
{
    use Queueable;

    public $deleteWhenMissingModels = true;

    public function __construct(public DutyAssignment $assignment, public ?string $reason = null)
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
        $d = $this->details();

        return (new MailMessage)
            ->subject("Can't make it: ".$d['role'])
            ->greeting('Hello '.$notifiable->name.',')
            ->line($d['message'])
            ->line('Duty: '.$d['role'])
            ->line('Event: '.$d['event'])
            ->line('When: '.$d['when'])
            ->action('Open the week board', $d['url']);
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        $d = $this->details();

        return [
            'type' => 'duty_declined',
            'assignment_id' => $this->assignment->id,
            'event_id' => $this->assignment->event_id,
            'role' => $d['role'],
            'event_title' => $d['event'],
            'starts_at' => $d['starts_at'],
            'reason' => $this->reason,
            'status' => "Can't make it",
            'url' => $d['url'],
            'message' => $d['message'],
        ];
    }

    /** @return array<string, string> */
    private function details(): array
    {
        $assignment = $this->assignment->loadMissing('event', 'dutyRole', 'user');
        $start = $assignment->event->starts_at->copy()->timezone(config('app.timezone'));
        $role = $assignment->dutyRole->name;
        $who = $assignment->user?->name ?? 'A member';
        $when = $start->format('l, F j, Y \a\t g:i A');
        $why = $this->reason ? ' Reason: '.__('terms.duty_card.reason.'.$this->reason).'.' : '';

        return [
            'role' => $role,
            'event' => $assignment->event->name,
            'when' => $when,
            'starts_at' => $start->toIso8601String(),
            'message' => "{$who} can't make it ({$role}, {$assignment->event->name}, {$when}).{$why} Please find someone.",
            'url' => route('roster.board', ['week' => $start->copy()->startOfWeek()->toDateString(), 'branch' => $assignment->branch_id]),
        ];
    }
}
