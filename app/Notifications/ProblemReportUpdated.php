<?php

namespace App\Notifications;

use App\Filament\Resources\ProblemReports\ProblemReportResource;
use App\Models\ProblemReport;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

/**
 * Bell message (and phone, through QueuePhonePush) about a problem report ticket: to the member when an admin changes its status or
 * replies, and to the super-admins when the member reopens it. In-app only, no email.
 */
class ProblemReportUpdated extends Notification implements ShouldQueue
{
    use Queueable;

    public const STATUS = 'status';

    public const REPLY = 'reply';

    public const REOPENED = 'reopened';

    public bool $deleteWhenMissingModels = true;

    public string $status;

    public function __construct(public ProblemReport $report, public string $kind, public bool $forAdmin = false)
    {
        $this->afterCommit();
        // The status at the time of the change, so a later change does not rewrite this message.
        $this->status = (string) $report->status;
    }

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** Admin copies only go to someone who is still a super-admin. */
    public function shouldSend(object $notifiable, string $channel): bool
    {
        if (! $this->forAdmin || ! $notifiable instanceof User) {
            return true;
        }

        return (bool) $notifiable->fresh()?->hasRole('super-admin');
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        $report = $this->report->loadMissing('user');
        $number = $report->number();

        $message = match (true) {
            $this->forAdmin => __('terms.tickets.notice.reopened', ['name' => $report->user?->name ?? __('terms.notice.someone'), 'number' => $number]),
            $this->kind === self::REPLY => __('terms.tickets.notice.reply', ['number' => $number]),
            default => __('terms.tickets.notice.status', ['number' => $number, 'status' => ProblemReport::label($this->status)]),
        };

        return [
            'type' => 'problem_report',
            'report_id' => $report->id,
            'status' => $this->status,
            'message' => $message,
            'url' => $this->forAdmin
                ? ProblemReportResource::getUrl('view', ['record' => $report], isAbsolute: false, panel: 'admin')
                : route('problem-report.show', $report, absolute: false),
        ];
    }
}
