<?php

namespace App\Notifications;

use App\Filament\Resources\Equipment\EquipmentItemResource;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

/** Saturday "N gear items are due for a check" in the admins' Alerts. Never email. $branch null = all branches (super-admin). */
class EquipmentChecksDue extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $count, public ?string $branch = null) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        $message = $this->branch === null
            ? trans_choice('gear_checks.alert_all', $this->count, ['count' => $this->count])
            : trans_choice('gear_checks.alert_branch', $this->count, ['count' => $this->count, 'branch' => $this->branch]);

        return [
            'type' => 'gear_checks_due',
            'count' => $this->count,
            'message' => $message,
            // The gear list with the "Due or overdue" filter on.
            'url' => EquipmentItemResource::getUrl('index', ['filters' => ['due' => ['isActive' => 1]]], isAbsolute: false, panel: 'admin'),
        ];
    }
}
