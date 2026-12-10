<?php

namespace App\Notifications;

use App\Enums\MailChannel;
use App\Notifications\Messages\ConsoleMail;
use App\Services\AccountSettings;
use App\Support\MailText;
use Carbon\CarbonInterface;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells a member an admin took them off a duty they were already told about (WeekBoard::removeSeat).
 * Same channels as DutyAssigned: always in-app, email unless they turned duty emails off.
 * The duty row is gone by the time this is sent, so it carries plain values, not the model.
 */
class DutyRemoved extends Notification implements ShouldQueue
{
    use Queueable;

    public $deleteWhenMissingModels = true;

    public function __construct(
        public string $role,
        public string $event,
        public ?CarbonInterface $startsAt,
        public int $eventId,
    ) {
        $this->afterCommit();
    }

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return app(AccountSettings::class)->wantsEmail($notifiable, AccountSettings::EMAIL_DUTY) ? ['database', 'mail'] : ['database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return ConsoleMail::on(MailChannel::Duty)
            ->subject(__('mail_text.removed.subject', ['role' => $this->role]))
            ->greeting(__('mail_text.hello', ['name' => $notifiable->name]))
            // Admin-typed names are escaped so they cannot form Markdown links.
            ->line(__('mail_text.removed.line', ['role' => MailText::escape($this->role), 'event' => MailText::escape($this->event), 'when' => $this->when()]))
            ->line(__('mail_text.removed.outro'))
            ->action(__('mail_text.open_dashboard'), route('dashboard'));
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'duty_removed',
            'event_id' => $this->eventId,
            'role' => $this->role,
            'event_title' => $this->event,
            'starts_at' => $this->local()?->toIso8601String() ?? '',
            'message' => __('mail_text.removed.line', ['role' => $this->role, 'event' => $this->event, 'when' => $this->when()]).' '.__('mail_text.removed.outro'),
        ];
    }

    private function local(): ?CarbonInterface
    {
        return $this->startsAt?->copy()->timezone(config('app.timezone'));
    }

    private function when(): string
    {
        return $this->local()?->format('l, F j, Y \a\t g:i A') ?? __('mail_text.date_tbc');
    }
}
