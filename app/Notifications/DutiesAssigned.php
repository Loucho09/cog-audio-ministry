<?php

namespace App\Notifications;

use App\Enums\MailChannel;
use App\Models\DutyAssignment;
use App\Notifications\Messages\ConsoleMail;
use App\Services\AccountSettings;
use Carbon\CarbonInterface;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Collection;

/**
 * One message for several new duties (RegularVolunteers): "You have 4 duties", with each date, time and duty.
 * Always in-app; email only if they have not turned duty emails off. It carries ids, not models: the list is read when the
 * message is sent, so one removed duty is left off instead of dropping the whole message.
 */
class DutiesAssigned extends Notification implements ShouldQueue
{
    use Queueable;

    /** For the member's own account: gone before the message is sent = nothing to send. */
    public $deleteWhenMissingModels = true;

    /** @param  list<int>  $assignmentIds */
    public function __construct(public array $assignmentIds)
    {
        $this->afterCommit();
    }

    /** Queued: nothing is sent when no duty on the list is still theirs. */
    public function shouldSend(object $notifiable, string $channel): bool
    {
        return $this->duties($notifiable)->isNotEmpty();
    }

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return app(AccountSettings::class)->wantsEmail($notifiable, AccountSettings::EMAIL_DUTY) ? ['database', 'mail'] : ['database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $duties = $this->duties($notifiable);

        $mail = ConsoleMail::on(MailChannel::Duty)
            ->subject($this->title($duties))
            ->greeting(__('mail_text.hello', ['name' => $notifiable->name]))
            ->line(__('mail_text.assigned_many.intro'));

        foreach ($duties as $duty) {
            $start = $this->start($duty);
            $mail->fact($start->format('D, M j'), $start->format('g:i A').' · '.$duty->dutyRole->name.' · '.$duty->event->name);
        }

        // Every duty of one message is in the member's own branch.
        $branch = $duties->first()?->event->branch;

        return $mail
            ->fact(__('mail_text.where'), filled($branch?->address) ? $branch->address : $branch?->name)
            ->action(__('mail_text.open_dashboard'), route('dashboard'))
            ->line(__('mail_text.assigned_many.outro'));
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        $duties = $this->duties($notifiable);

        return [
            'type' => 'duties_assigned',
            'duties' => $duties->map(fn (DutyAssignment $duty) => [
                'assignment_id' => $duty->id,
                'event_id' => $duty->event_id,
                'role' => $duty->dutyRole->name,
                'event_title' => $duty->event->name,
                'starts_at' => $this->start($duty)->toIso8601String(),
            ])->all(),
            'message' => $this->title($duties),
        ];
    }

    /** @param  Collection<int, DutyAssignment>  $duties */
    private function title(Collection $duties): string
    {
        return trans_choice('mail_text.assigned_many.subject', $duties->count(), ['count' => $duties->count()]);
    }

    private function start(DutyAssignment $duty): CarbonInterface
    {
        return $duty->event->starts_at->copy()->timezone(config('app.timezone'));
    }

    /** @return Collection<int, DutyAssignment> the duties still theirs, not declined or swapped away, by date */
    private function duties(object $notifiable): Collection
    {
        return DutyAssignment::query()->active()
            ->whereKey($this->assignmentIds)
            ->where('user_id', $notifiable->getKey())
            ->with(['event.branch', 'dutyRole'])
            ->get()
            ->sortBy(fn (DutyAssignment $duty) => [$duty->event->starts_at->getTimestamp(), $duty->id])
            ->values();
    }
}
