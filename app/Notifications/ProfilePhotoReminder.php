<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

/** "Add your profile photo." In-app only (never email), sent once to an account with no photo when it signs in. */
class ProfilePhotoReminder extends Notification
{
    public const TYPE = 'profile_photo';

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => self::TYPE,
            'message' => __('terms.photo_reminder.notice'),
            'url' => route('profile.edit').'#photo',
        ];
    }
}
