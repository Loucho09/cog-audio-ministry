<?php

namespace App\Notifications;

use App\Enums\MailChannel;
use App\Filament\Resources\ProblemReports\ProblemReportResource;
use App\Models\ProblemReport;
use App\Models\User;
use App\Notifications\Messages\ConsoleMail;
use App\Support\MailText;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Bell alert (with live pop-up and phone message) and email to super-admins when someone uses "Report a problem". */
class ProblemReported extends Notification implements ShouldQueue
{
    use Queueable;

    public bool $deleteWhenMissingModels = true;

    public function __construct(public ProblemReport $report)
    {
        $this->afterCommit();
    }

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    /** Queued: skip anyone who is no longer a super-admin when it sends. */
    public function shouldSend(object $notifiable, string $channel): bool
    {
        if (! $notifiable instanceof User) {
            return true;
        }

        return (bool) $notifiable->fresh()?->hasRole('super-admin');
    }

    /** @return array<string, mixed> Same shape as the other bell messages (type + message + url). */
    public function toArray(object $notifiable): array
    {
        $report = $this->report->loadMissing('user');

        return [
            'type' => 'problem_report',
            'report_id' => $report->id,
            'message' => __('terms.notice.problem_reported', ['name' => $report->user?->name ?? __('terms.notice.someone')]),
            // Relative, so the link never carries a stale host. Panel passed explicitly: a queue worker has no current panel.
            'url' => ProblemReportResource::getUrl('view', ['record' => $report], isAbsolute: false, panel: 'admin'),
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $report = $this->report->loadMissing('user');

        return ConsoleMail::on(MailChannel::Account)
            ->subject('Problem reported by '.($report->user?->name ?? 'a member'))
            ->title('Someone reported a problem')
            ->line(MailText::escape($report->message))
            ->fact('From', $report->user?->name)
            ->fact('Page', $report->page_url)
            ->action('See the report', ProblemReportResource::getUrl('view', ['record' => $report], panel: 'admin'));
    }
}
