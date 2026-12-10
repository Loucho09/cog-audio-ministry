<?php

namespace App\Notifications;

use App\Enums\MailChannel;
use App\Models\Announcement;
use App\Notifications\Messages\ConsoleMail;
use App\Services\AccountSettings;
use App\Support\MailText;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells a member about a new announcement. Always in-app (bell). Email only when
 * the post has "Also email members" on AND the member has email notifications on.
 */
class AnnouncementPosted extends Notification implements ShouldQueue
{
    use Queueable;

    public $deleteWhenMissingModels = true;

    public function __construct(public Announcement $announcement)
    {
        $this->afterCommit();
    }

    /**
     * Last check at send time: a deleted, unpublished or expired post is not announced, and the member must still be
     * in its audience (a branch move after the send was queued is respected).
     */
    public function shouldSend(object $notifiable, string $channel): bool
    {
        $live = Announcement::query()->live()->whereKey($this->announcement->getKey())->first();

        return $live !== null && $live->audience()->whereKey($notifiable->getKey())->exists();
    }

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        // A private message always goes by email too (bell + email), unless the member turned announcement emails off.
        $wanted = $this->announcement->send_email || $this->announcement->isPrivate();
        $email = $wanted && app(AccountSettings::class)->wantsEmail($notifiable, AccountSettings::EMAIL_ANNOUNCEMENTS);

        return $email ? ['database', 'mail'] : ['database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = ConsoleMail::on(MailChannel::Announcement)
            ->subject(__($this->announcement->isPrivate() ? 'mail_text.announcement.private_subject' : 'mail_text.announcement.subject', ['title' => $this->announcement->title]))
            ->greeting(__('mail_text.hello', ['name' => $notifiable->name]))
            ->title($this->announcement->title);

        // Each line shows as typed: escaped, so "- Loucho" is not a list and admin text never becomes a link.
        foreach (preg_split('/\R/', (string) $this->announcement->body) ?: [] as $line) {
            if (trim($line) !== '') {
                $mail->line(MailText::escape(trim($line)));
            }
        }

        return $mail->action(__('mail_text.open_dashboard'), route('dashboard'));
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'announcement',
            'announcement_id' => $this->announcement->id,
            'title' => $this->announcement->title,
            'url' => route('dashboard'),
            'message' => ($this->announcement->isPrivate() ? 'Message for you: ' : 'New announcement: ').$this->announcement->title,
        ];
    }
}
