<?php

namespace App\Notifications;

use App\Enums\DutyStatus;
use App\Enums\MailChannel;
use App\Models\DutyAssignment;
use App\Notifications\Messages\ConsoleMail;
use App\Services\AccountSettings;
use Carbon\CarbonInterface;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Ramsey\Uuid\Uuid;

/** Reminds a member of an upcoming duty ("day_before" or "soon"). Always in-app; email only if they have not turned it off. */
class DutyReminder extends Notification implements ShouldQueue
{
    use Queueable;

    public const DAY_BEFORE = 'day_before';

    public const SOON = 'soon';

    public $deleteWhenMissingModels = true;

    /** Event start the reminder was claimed for; if it moves before sending, the reminder is dropped. */
    public ?CarbonInterface $expectedStart;

    /** "today" or "tomorrow" for a day-before reminder, decided when it is created (not when the queue runs it). */
    public string $day;

    public function __construct(public DutyAssignment $assignment, public string $kind, ?CarbonInterface $expectedStart = null)
    {
        $this->expectedStart = $expectedStart ?? $assignment->loadMissing('event')->event?->starts_at;
        $tz = config('app.timezone');
        $this->day = $this->expectedStart?->copy()->timezone($tz)->isSameDay(now($tz)) ? 'today' : 'tomorrow';
        // Same duty, member, kind and start => same id, so a retry can see the notice is already in Alerts.
        $this->id = Uuid::uuid5(Uuid::NAMESPACE_URL, 'duty-reminder:'.$assignment->id.':'.$assignment->user_id.':'.$kind.':'.$this->expectedStart?->getTimestamp())->toString();
        $this->afterCommit();
    }

    /** Last check at send time: the duty must still be accepted, the member's own, and the start unchanged. */
    public function shouldSend(object $notifiable, string $channel): bool
    {
        $assignment = $this->assignment->fresh(['event']);
        $start = $assignment?->event?->starts_at;

        return $assignment !== null
            && $assignment->status === DutyStatus::Accepted
            && $assignment->user_id !== null
            && (int) $assignment->user_id === (int) $notifiable->id
            && $start !== null
            && $start->isFuture()
            && $this->expectedStart !== null
            && $start->equalTo($this->expectedStart);
    }

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return app(AccountSettings::class)->wantsEmail($notifiable, AccountSettings::EMAIL_REMINDERS) ? ['database', 'mail'] : ['database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $d = $this->details();
        $hours = (int) config('ministry.reminders.soon_hours', 2);
        $phrase = $this->kind === self::SOON
            ? trans_choice('mail_text.reminder.soon', $hours, ['count' => $hours])
            : __('mail_text.reminder.'.$this->day);

        return ConsoleMail::on(MailChannel::Duty)
            ->subject(__('mail_text.reminder.subject', ['role' => $d['role'], 'phrase' => $phrase]))
            ->greeting(__('mail_text.hello', ['name' => $notifiable->name]))
            ->title(__('mail_text.reminder.title', ['phrase' => $phrase]))
            ->line(__('mail_text.reminder.intro'))
            ->fact(__('mail_text.duty'), $d['role'])
            ->fact(__('mail_text.event'), $d['event'])
            ->fact(__('mail_text.when'), $d['when'])
            ->fact(__('mail_text.where'), $d['place'])
            ->action(__('mail_text.open_dashboard'), route('dashboard'));
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        $d = $this->details();

        return [
            'type' => $this->kind === self::SOON ? 'duty_reminder_soon' : 'duty_reminder_day',
            'assignment_id' => $this->assignment->id,
            'event_id' => $this->assignment->event_id,
            'role' => $d['role'],
            'event_title' => $d['event'],
            'starts_at' => $d['starts_at'],
            'place' => $d['place'],
            'message' => __('mail_text.reminder.message', ['phrase' => $d['phrase'], 'role' => $d['role'], 'event' => $d['event'], 'when' => $d['when'], 'place' => $d['place']]),
        ];
    }

    /** @return array<string, string> */
    private function details(): array
    {
        $assignment = $this->assignment->loadMissing('event.branch', 'dutyRole');
        $event = $assignment->event;
        $branch = $event?->branch;
        $start = $event?->starts_at?->copy()->timezone(config('app.timezone'));

        $hours = (int) config('ministry.reminders.soon_hours', 2);
        $phrase = $this->kind === self::SOON
            ? trans_choice('mail_text.reminder.soon', $hours, ['count' => $hours])
            : __('mail_text.reminder.'.$this->day);

        return [
            'role' => (string) $assignment->dutyRole?->name,
            'event' => (string) $event?->name,
            'when' => $start?->format('l, F j \a\t g:i A') ?? __('mail_text.reminder.date_tbc'),
            'starts_at' => $start?->toIso8601String() ?? '',
            'place' => filled($branch?->address) ? $branch->address : (string) $branch?->name,
            'phrase' => $phrase,
        ];
    }
}
