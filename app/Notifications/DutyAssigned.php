<?php

namespace App\Notifications;

use App\Enums\DutyStatus;
use App\Enums\MailChannel;
use App\Models\DutyAssignment;
use App\Notifications\Messages\ConsoleMail;
use App\Services\AccountSettings;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Tells a member an admin gave them a duty. Always in-app; email only if they have not turned it off. */
class DutyAssigned extends Notification implements ShouldQueue
{
    use Queueable;

    public $deleteWhenMissingModels = true;

    public function __construct(public DutyAssignment $assignment)
    {
        $this->afterCommit();
    }

    /** Queued: send only if the duty still exists, still belongs to this member and was not declined or swapped away. */
    public function shouldSend(object $notifiable, string $channel): bool
    {
        $assignment = $this->assignment->fresh();

        return $assignment !== null
            && $assignment->user_id !== null
            && (int) $assignment->user_id === (int) $notifiable->getKey()
            && ! in_array($assignment->status, [DutyStatus::Declined, DutyStatus::Swapped], true);
    }

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return app(AccountSettings::class)->wantsEmail($notifiable, AccountSettings::EMAIL_DUTY) ? ['database', 'mail'] : ['database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $d = $this->details($notifiable);

        return ConsoleMail::on(MailChannel::Duty)
            ->subject(__('mail_text.assigned.subject', ['role' => $d['role']]))
            ->greeting(__('mail_text.hello', ['name' => $notifiable->name]))
            ->line(__('mail_text.assigned.intro'))
            ->fact(__('mail_text.duty'), $d['role'])
            ->fact(__('mail_text.event'), $d['event'])
            ->fact(__('mail_text.when'), $d['when'])
            ->fact(__('mail_text.where'), $d['place'])
            ->action(__('mail_text.open_dashboard'), route('dashboard'))
            ->line(__('mail_text.assigned.outro'));
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        $d = $this->details($notifiable);

        return [
            'type' => 'duty_assigned',
            'assignment_id' => $this->assignment->id,
            'event_id' => $this->assignment->event_id,
            'role' => $d['role'],
            'event_title' => $d['event'],
            'starts_at' => $d['starts_at'],
            'place' => $d['place'],
            'message' => "You were given {$d['role']} for {$d['event']} on {$d['when']}.",
        ];
    }

    /** @return array<string, string> */
    private function details(object $notifiable): array
    {
        $assignment = $this->assignment->loadMissing('event.branch', 'dutyRole');
        $event = $assignment->event;
        $branch = $event->branch;
        $start = $event->starts_at?->copy()->timezone(config('app.timezone'));

        $place = filled($branch?->address) ? $branch->address : (string) $branch?->name;

        if ($notifiable->branch_id !== null && (int) $notifiable->branch_id !== (int) $event->branch_id) {
            $place .= ' ('.$branch?->name.' branch)';
        }

        return [
            'role' => $assignment->dutyRole->name,
            'event' => $event->name,
            'when' => $start?->format('l, F j, Y \a\t g:i A') ?? 'a date to be confirmed',
            'starts_at' => $start?->toIso8601String() ?? '',
            'place' => $place,
        ];
    }
}
