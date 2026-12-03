# Account settings: module interface
Date: 2026-12-03
Status: accepted ("as you recommend", owner pre-approval for the overnight run)
Related: [[account-settings]], [[account-settings-migration]], [[tagalog-strings]]

## Interface
`App\Services\AccountSettings` (container-resolved, no constructor deps):
- `for(User $user): array` → `['locale' => 'en'|'tl', 'theme' => 'system'|'light'|'dark', 'emails' => [type => bool]]`. Missing or null prefs read as "on".
- `update(User $user, array $input): array` → saves only the keys given (`locale`, `theme`, `emails[type]`), returns the same shape as `for()`. Unknown keys (role, branch_id, is_admin, ...) are ignored. A bad locale/theme value or unknown email type throws `InvalidArgumentException` (the Form Request validates first, so users never see it).
- `wantsEmail(object $notifiable, string $type): bool` → false when the account master switch `email_notifications` is off, or that type is off. A non-User notifiable gets `true`. Unknown type throws `InvalidArgumentException` (programming error).
- Constants: `LOCALES`, `THEMES`, `EMAIL_TYPES` (`duty`, `swaps`, `reminders`, `announcements`).

## Seam
Notification classes call `app(AccountSettings::class)->wantsEmail($notifiable, AccountSettings::EMAIL_*)` in `via()`. Columns are written with `forceFill` inside the module only; they are not in `User::$fillable`.

## Email type map
- `duty`: DutyAssigned, DutyDeclined (admins).
- `swaps`: DutySwapUpdated.
- `reminders`: DutyReminder, GearReturnReminder.
- `announcements`: AnnouncementPosted (still also needs the post's "Also email members").
- Always sent, no toggle: QueuedResetPassword, WelcomeSetPassword (security), NewJoinApplication (staff alert, not a listed type).
- In-app (database) channel is always on.

## Existing master switch
`users.email_notifications` (profile page "Email me about my duties") stays as the master switch; no data change, no drive-by edit of the profile page. The Settings page shows a note with a link to Profile when it is off.
