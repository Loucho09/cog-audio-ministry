<?php

namespace App\Notifications;

use App\Models\Announcement;
use App\Services\AccountSettings;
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
        $mail = (new MailMessage)
            ->subject(__($this->announcement->isPrivate() ? 'mail_text.announcement.private_subject' : 'mail_text.announcement.subject', ['title' => $this->announcement->title]))
            ->greeting(__('mail_text.hello', ['name' => $notifiable->name]))
            ->line(self::plain($this->announcement->title));

        foreach (preg_split('/\R/', (string) $this->announcement->body) ?: [] as $line) {
            if (trim($line) !== '') {
                $mail->line(self::plain($line));
            }
        }

        return $mail->action(__('mail_text.open_dashboard'), route('dashboard'));
    }

    /** Mail lines are Markdown: backslash-escape specials so admin text can never become a link, image or heading. */
    public static function plain(string $text): string
    {
        return preg_replace('/([\\`*_{}\[\]()<>#!|~&])/', '\\\\$1', $text) ?? $text;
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
