<?php

namespace App\Notifications;

use App\Enums\MailChannel;
use App\Filament\Pages\Reports;
use App\Models\User;
use App\Notifications\Messages\ConsoleMail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Collection;

/** Monthly list for admins: members with no duty and no sign-in for 60 days, with a friendly message to send them. */
class QuietMembersFound extends Notification implements ShouldQueue
{
    use Queueable;

    /** @param  array<int, array{name: string, branch: ?string, last_seen: ?string}>  $members */
    public function __construct(public array $members) {}

    /** @param  Collection<int, User>  $users */
    public static function for(Collection $users): self
    {
        return new self($users->map(fn (User $u) => [
            'name' => (string) $u->name,
            'branch' => $u->branch?->name,
            'last_seen' => $u->last_seen_at?->timezone(config('app.timezone'))->format('M j, Y'),
        ])->values()->all());
    }

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $count = count($this->members);
        $mail = ConsoleMail::on(MailChannel::Team)
            ->subject(trans_choice('roster.quiet.subject', $count, ['count' => $count]))
            ->title(__('roster.quiet.title'))
            ->line(__('roster.quiet.intro'));

        foreach (array_slice($this->members, 0, 40) as $member) {
            $mail->fact($member['name'], trim(($member['branch'] ? $member['branch'].' · ' : '').($member['last_seen']
                ? __('roster.quiet.last_seen', ['date' => $member['last_seen']])
                : __('roster.quiet.never_seen'))));
        }

        return $mail
            ->fact(__('roster.quiet.message_label'), __('roster.quiet.message', ['name' => 'there']))
            ->action(__('roster.quiet.open_reports'), Reports::getUrl(panel: 'admin'));
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        $count = count($this->members);

        return [
            'type' => 'quiet_members',
            'count' => $count,
            'message' => trans_choice('roster.quiet.subject', $count, ['count' => $count]),
        ];
    }
}
