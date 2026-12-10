<?php

namespace App\Notifications;

use App\Enums\MailChannel;
use App\Enums\SwapStatus;
use App\Filament\Resources\DutySwaps\DutySwapResource;
use App\Models\DutySwap;
use App\Notifications\Messages\ConsoleMail;
use App\Services\AccountSettings;
use App\Support\MailText;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * One class for the three swap events (claimed, approved, rejected); the text adapts to the
 * recipient (admin, offerer or claimer). Always in-app; email only if they have not turned it off.
 */
class DutySwapUpdated extends Notification implements ShouldQueue
{
    use Queueable;

    public const CLAIMED = 'swap_claimed';

    public const APPROVED = 'swap_approved';

    public const REJECTED = 'swap_rejected';

    public const REQUESTED = 'swap_requested';

    public $deleteWhenMissingModels = true;

    public function __construct(public DutySwap $swap, public string $type, public ?string $reason = null)
    {
        $this->afterCommit();
    }

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return app(AccountSettings::class)->wantsEmail($notifiable, AccountSettings::EMAIL_SWAPS) ? ['database', 'mail'] : ['database'];
    }

    /** A claim message is dropped if the swap moved on (cancelled, decided) before the queue sent it. */
    public function shouldSend(object $notifiable, string $channel): bool
    {
        $stillWaitingFor = match ($this->type) {
            self::CLAIMED => SwapStatus::Claimed,
            self::REQUESTED => SwapStatus::Open,
            default => null,
        };

        if ($stillWaitingFor === null) {
            return true;
        }

        return DutySwap::query()->whereKey($this->swap->id)->where('status', $stillWaitingFor)->exists();
    }

    public function toMail(object $notifiable): MailMessage
    {
        // Email in the recipient's language (the sender sets it from User::preferredLocale).
        // Names go into Markdown lines escaped, so they cannot become links; the subject stays plain text.
        $d = $this->details($notifiable, app()->getLocale());
        $md = $this->details($notifiable, app()->getLocale(), forMail: true);

        return ConsoleMail::on(MailChannel::Duty)
            ->subject($d['subject'])
            ->greeting(__('mail_text.hello', ['name' => $notifiable->name]))
            ->line($md['message'])
            ->fact(__('mail_text.duty'), $d['role'])
            ->fact(__('mail_text.event'), $d['event'])
            ->fact(__('mail_text.when'), $d['when'])
            ->fact(__('mail_text.status'), $d['status'])
            ->action($d['action'], $d['url']);
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        $d = $this->details($notifiable);

        return [
            'type' => $this->type,
            'swap_id' => $this->swap->id,
            'assignment_id' => $this->swap->duty_assignment_id,
            'event_id' => $this->swap->assignment?->event_id,
            'role' => $d['role'],
            'event_title' => $d['event'],
            'starts_at' => $d['starts_at'],
            'status' => $d['status'],
            'url' => $d['url'],
            'message' => $d['message'],
        ];
    }

    /** @return array<string, string> */
    private function details(object $notifiable, string $locale = 'en', bool $forMail = false): array
    {
        $e = fn (?string $text): string => $forMail ? MailText::escape($text) : (string) $text;
        // In-app messages are stored in English; emails pass the recipient's language.
        $t = fn (string $key, array $replace = []) => __('mail_text.swap.'.$key, $replace, $locale);

        $swap = $this->swap->loadMissing('assignment.event', 'assignment.dutyRole', 'offeredBy', 'claimedBy');
        $event = $swap->assignment?->event;
        $start = $event?->starts_at?->copy()->timezone(config('app.timezone'));

        $role = $e($swap->assignment?->dutyRole?->name ?? 'a duty');
        $title = $e($event?->name ?? 'an event');
        $when = $start?->format('l, F j, Y \a\t g:i A') ?? 'a date to be confirmed';
        $offerer = $e($swap->offeredBy?->name ?? 'A member');
        $claimer = $e($swap->claimedBy?->name ?? 'a member');
        $isAdmin = method_exists($notifiable, 'isAdminRole') && $notifiable->isAdminRole();
        $isOfferer = (int) $notifiable->getKey() === (int) $swap->offered_by;
        $what = $t('what', ['role' => $role, 'event' => $title, 'when' => $when]);

        $why = $this->reason ? ' ('.__('terms.duty_card.reason.'.$this->reason, [], $locale).')' : '';
        $names = ['role' => $role, 'what' => $what, 'offerer' => $offerer, 'claimer' => $claimer, 'why' => $why];

        [$subject, $message, $status] = match ($this->type) {
            self::REQUESTED => [$t('requested_subject', $names), $t('requested', $names), $t('requested_status')],
            self::CLAIMED => $isAdmin
                ? [$t('admin_claimed_subject', $names), $t('admin_claimed', $names), $t('waiting_admin')]
                : [$t('claimed_subject', $names), $t('claimed', $names), $t('waiting_admin')],
            self::APPROVED => $isOfferer
                ? [$t('approved_subject', $names), $t('approved_offerer', $names), $t('approved_status')]
                : [$t('approved_subject', $names), $t('approved_claimer', $names), $t('approved_status')],
            default => $isOfferer
                ? [$t('rejected_subject', $names), $t('rejected_offerer', $names), $t('rejected_status')]
                : [$t('rejected_subject', $names), $t('rejected_other', $names), $t('rejected_status')],
        };

        return [
            'subject' => $subject,
            'message' => $message,
            'status' => $status,
            'role' => $role,
            'event' => $title,
            'when' => $when,
            'starts_at' => $start?->toIso8601String() ?? '',
            'url' => $isAdmin ? DutySwapResource::getUrl('index', panel: 'admin') : route('dashboard'),
            'action' => $isAdmin ? $t('open_swaps') : __('mail_text.open_dashboard', [], $locale),
        ];
    }
}
