<?php

namespace App\Notifications;

use App\Enums\SwapStatus;
use App\Filament\Resources\DutySwaps\DutySwapResource;
use App\Models\DutySwap;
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
        return ($notifiable->email_notifications ?? true) ? ['database', 'mail'] : ['database'];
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
        $d = $this->details($notifiable);

        return (new MailMessage)
            ->subject($d['subject'])
            ->greeting('Hello '.$notifiable->name.',')
            ->line($d['message'])
            ->line('Duty: '.$d['role'])
            ->line('Event: '.$d['event'])
            ->line('When: '.$d['when'])
            ->line('Status: '.$d['status'])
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
    private function details(object $notifiable): array
    {
        $swap = $this->swap->loadMissing('assignment.event', 'assignment.dutyRole', 'offeredBy', 'claimedBy');
        $event = $swap->assignment?->event;
        $start = $event?->starts_at?->copy()->timezone(config('app.timezone'));

        $role = $swap->assignment?->dutyRole?->name ?? 'a duty';
        $title = $event?->name ?? 'an event';
        $when = $start?->format('l, F j, Y \a\t g:i A') ?? 'a date to be confirmed';
        $offerer = $swap->offeredBy?->name ?? 'A member';
        $claimer = $swap->claimedBy?->name ?? 'a member';
        $isAdmin = method_exists($notifiable, 'isAdminRole') && $notifiable->isAdminRole();
        $isOfferer = (int) $notifiable->getKey() === (int) $swap->offered_by;
        $what = "{$role} for {$title} on {$when}";

        $why = $this->reason ? ' ('.__('terms.duty_card.reason.'.$this->reason).')' : '';

        [$subject, $message, $status] = match ($this->type) {
            self::REQUESTED => ['Can you cover? '.$role, "{$offerer} can't serve{$why} and asked you to cover {$what}. Open your dashboard to say yes.", 'Waiting for your answer'],
            self::CLAIMED => $isAdmin
                ? ['Cover needs approval: '.$role, "{$claimer} offered to cover {$offerer}'s {$what}. Please approve or reject.", 'Waiting for admin approval']
                : ['Someone offered to cover: '.$role, "{$claimer} offered to cover your {$what}. Waiting for an admin to approve.", 'Waiting for admin approval'],
            self::APPROVED => $isOfferer
                ? ['Cover approved: '.$role, "Your cover request was approved. {$claimer} now covers {$what}. You are released from this duty.", 'Approved']
                : ['Cover approved: '.$role, "Your cover offer was approved. You now have {$what}.", 'Approved'],
            default => $isOfferer
                ? ['Cover not approved: '.$role, "Your cover request was not approved. You are still on duty for {$what}.", 'Rejected']
                : ['Cover not approved: '.$role, "The cover for {$what} was not approved. {$offerer} stays on this duty.", 'Rejected'],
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
            'action' => $isAdmin ? 'Open swaps' : 'Open my dashboard',
        ];
    }
}
