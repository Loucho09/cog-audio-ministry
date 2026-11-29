<?php

namespace App\Notifications;

use App\Models\Announcement;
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

    /** Last check at send time: a deleted, unpublished or expired post is not announced. */
    public function shouldSend(object $notifiable, string $channel): bool
    {
        $fresh = Announcement::query()->live()->whereKey($this->announcement->getKey())->first();

        return $fresh !== null;
    }

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        $email = $this->announcement->send_email && ($notifiable->email_notifications ?? true);

        return $email ? ['database', 'mail'] : ['database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject('Announcement: '.$this->announcement->title)
            ->greeting('Hello '.$notifiable->name.',')
            ->line($this->announcement->title);

        foreach (preg_split('/\R/', (string) $this->announcement->body) ?: [] as $line) {
            if (trim($line) !== '') {
                $mail->line($line);
            }
        }

        return $mail->action('Open my dashboard', route('dashboard'));
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'announcement',
            'announcement_id' => $this->announcement->id,
            'title' => $this->announcement->title,
            'url' => route('dashboard'),
            'message' => 'New announcement: '.$this->announcement->title,
        ];
    }
}
