<?php

namespace App\Notifications;

use App\Models\EquipmentLoan;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** An admin's nudge to bring borrowed gear back. Always in-app; email only if the member has not turned it off. */
class GearReturnReminder extends Notification implements ShouldQueue
{
    use Queueable;

    public $deleteWhenMissingModels = true;

    public function __construct(public EquipmentLoan $loan)
    {
        $this->afterCommit();
    }

    /** Stop quietly if the gear came back before the queue ran. */
    public function shouldSend(object $notifiable, string $channel): bool
    {
        return $this->loan->fresh()?->returned_at === null;
    }

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ($notifiable->email_notifications ?? true) ? ['database', 'mail'] : ['database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Please return '.$this->itemName())
            ->greeting('Hello '.$notifiable->name.',')
            ->line($this->message())
            ->action('See my dashboard', $this->url());
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'gear-reminder',
            'loan_id' => $this->loan->id,
            'item_name' => $this->itemName(),
            'url' => $this->url(),
            'message' => $this->message(),
        ];
    }

    private function itemName(): string
    {
        return (string) $this->loan->loadMissing('item')->item?->name;
    }

    private function message(): string
    {
        return 'Please return '.$this->itemName().' to the audio team. Thank you!';
    }

    private function url(): string
    {
        $token = $this->loan->item?->qr_token;

        return $token ? route('equipment.scan', $token) : route('dashboard');
    }
}
