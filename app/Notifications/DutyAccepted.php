<?php

namespace App\Notifications;

use App\Enums\MailChannel;
use App\Models\DutyAssignment;
use App\Notifications\Messages\ConsoleMail;
use App\Services\AccountSettings;
use App\Support\MailText;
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
        // Names go into Markdown lines escaped, so they cannot become links; the subject stays plain text.
        $d = $this->details(app()->getLocale());
        $md = $this->details(app()->getLocale(), forMail: true);

        return ConsoleMail::on(MailChannel::Duty)
            ->subject(__('mail_text.accepted.subject', ['who' => $d['who'], 'role' => $d['role']]))
            ->greeting(__('mail_text.hello', ['name' => $notifiable->name]))
            ->line($md['message'])
            ->fact(__('mail_text.duty'), $d['role'])
            ->fact(__('mail_text.event'), $d['event'])
            ->fact(__('mail_text.when'), $d['when'])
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
    private function details(string $locale = 'en', bool $forMail = false): array
    {
        $e = fn (?string $text): string => $forMail ? MailText::escape($text) : (string) $text;
        // In-app messages are stored in English; the email passes the recipient's language.
        $assignment = $this->assignment->loadMissing('event', 'dutyRole', 'user');
        $start = $assignment->event->starts_at->copy()->timezone(config('app.timezone'));
        $role = $e($assignment->dutyRole->name);
        $who = $e($assignment->user?->name ?? __('mail_text.declined.someone', [], $locale));
        $event = $e($assignment->event->name);
        $when = $start->format('l, F j, Y \a\t g:i A');

        return [
            'who' => $who,
            'role' => $role,
            'event' => $event,
            'when' => $when,
            'starts_at' => $start->toIso8601String(),
            'message' => __('mail_text.accepted.message', ['who' => $who, 'role' => $role, 'event' => $event], $locale),
            'url' => route('roster.board', ['week' => $start->copy()->startOfWeek()->toDateString(), 'branch' => $assignment->branch_id]),
        ];
    }
}
