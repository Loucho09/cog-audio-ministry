<?php

namespace App\Services;

use App\Models\User;
use InvalidArgumentException;

/**
 * One account's own preferences: language, theme and which emails they get.
 * The only place that reads or writes users.locale, users.theme and users.notification_prefs.
 * See brain/Decisions/account-settings-interface.md.
 */
class AccountSettings
{
    public const LOCALES = ['en', 'tl'];

    public const THEMES = ['system', 'light', 'dark'];

    public const EMAIL_DUTY = 'duty';

    public const EMAIL_SWAPS = 'swaps';

    public const EMAIL_REMINDERS = 'reminders';

    public const EMAIL_ANNOUNCEMENTS = 'announcements';

    public const EMAIL_TYPES = [self::EMAIL_DUTY, self::EMAIL_SWAPS, self::EMAIL_REMINDERS, self::EMAIL_ANNOUNCEMENTS];

    /**
     * @return array{locale: string, theme: string, emails: array<string, bool>}
     */
    public function for(User $user): array
    {
        $prefs = is_array($user->notification_prefs) ? $user->notification_prefs : [];

        $emails = [];
        foreach (self::EMAIL_TYPES as $type) {
            $emails[$type] = ($prefs[$type] ?? true) !== false;
        }

        return [
            'locale' => in_array($user->locale, self::LOCALES, true) ? $user->locale : self::LOCALES[0],
            'theme' => in_array($user->theme, self::THEMES, true) ? $user->theme : self::THEMES[0],
            'emails' => $emails,
        ];
    }

    /**
     * Save only the keys given. Anything else in $input (role, branch_id, ...) is ignored.
     *
     * @param  array{locale?: string, theme?: string, emails?: array<string, mixed>}  $input
     * @return array{locale: string, theme: string, emails: array<string, bool>}
     *
     * @throws InvalidArgumentException for an unknown locale, theme or email type.
     */
    public function update(User $user, array $input): array
    {
        $changes = [];

        if (array_key_exists('locale', $input)) {
            $changes['locale'] = $this->checked($input['locale'], self::LOCALES, 'locale');
        }

        if (array_key_exists('theme', $input)) {
            $changes['theme'] = $this->checked($input['theme'], self::THEMES, 'theme');
        }

        if (array_key_exists('emails', $input)) {
            $emails = $this->for($user)['emails'];
            foreach ((array) $input['emails'] as $type => $on) {
                $this->checked($type, self::EMAIL_TYPES, 'email type');
                $emails[$type] = (bool) $on;
            }
            $changes['notification_prefs'] = $emails;
        }

        if ($changes !== []) {
            // forceFill: these columns are deliberately not mass-assignable.
            $user->forceFill($changes)->save();
        }

        return $this->for($user);
    }

    /**
     * Should this notifiable get an email of this type? In-app notifications never ask.
     *
     * @throws InvalidArgumentException for an unknown email type.
     */
    public function wantsEmail(object $notifiable, string $type): bool
    {
        $this->checked($type, self::EMAIL_TYPES, 'email type');

        if (! $notifiable instanceof User) {
            return true;
        }

        // Master switch from the profile page ("Email me about my duties"). Null means on.
        if ($notifiable->email_notifications === false) {
            return false;
        }

        return $this->for($notifiable)['emails'][$type];
    }

    /** @param  array<int, string>  $allowed */
    private function checked(mixed $value, array $allowed, string $what): string
    {
        if (! is_string($value) || ! in_array($value, $allowed, true)) {
            throw new InvalidArgumentException("Unknown {$what}.");
        }

        return $value;
    }
}
