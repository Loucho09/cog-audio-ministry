<?php

namespace App\Notifications;

use App\Enums\MailChannel;
use App\Filament\Resources\Supplies\SupplyResource;
use App\Models\Supply;
use App\Notifications\Messages\ConsoleMail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Sent once to the branch admins when a supply drops to its low point. */
class SupplyRunningLow extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public string $name, public int $quantity, public ?string $unit, public ?string $branch) {}

    public static function for(Supply $supply): self
    {
        return new self((string) $supply->name, (int) $supply->quantity, $supply->unit, $supply->branch?->name);
    }

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    private function left(): string
    {
        return trim($this->quantity.' '.($this->unit ?? ''));
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = ConsoleMail::on(MailChannel::Team)
            ->subject(__('supplies.low.subject', ['name' => $this->name]))
            ->title(__('supplies.low.title'))
            ->line(__('supplies.low.intro'))
            ->fact($this->name, __('supplies.low.left', ['count' => $this->left()]));

        if ($this->branch) {
            $mail->fact(__('supplies.low.branch'), $this->branch);
        }

        return $mail->action(__('supplies.low.open'), SupplyResource::getUrl(panel: 'admin'));
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'supply_low',
            'name' => $this->name,
            'quantity' => $this->quantity,
            'message' => __('supplies.low.message', ['name' => $this->name, 'count' => $this->left()]),
        ];
    }
}
