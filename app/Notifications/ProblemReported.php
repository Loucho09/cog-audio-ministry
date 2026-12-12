<?php

namespace App\Notifications;

use App\Enums\MailChannel;
use App\Filament\Resources\ProblemReports\ProblemReportResource;
use App\Models\ProblemReport;
use App\Notifications\Messages\ConsoleMail;
use App\Support\MailText;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Email to super-admins when someone uses "Report a problem". */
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
        return ['mail'];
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
