# Account settings
Status: planned
Phase: 7 (post-launch feature, queued after [[admin-dashboard-mix]])
Goal: Every signed-in account (member, branch-admin, super-admin) has one Settings page where they change their own preferences.
Users: member | branch-admin | super-admin
Screens / routes:
- `/settings` (signed-in only), linked from the member sidebar ("Settings") and the admin dashboard / Filament user menu.
- Sections (v1, owner to confirm): Language, Appearance, Notifications, Account (name, email, password: reuse the Breeze profile page, do not duplicate).
Data changes (owner approval needed before migration):
- `users.locale` (string, default `en`): `en` English, `tl` Tagalog.
- `users.theme` (string, default `system`): `system` | `light` | `dark`.
- `users.notification_prefs` (json, nullable): email on/off per type (duty assigned, swap/cover, reminders, announcements). In-app notifications always stay on.
Behaviour:
- Default language is English for everyone. Tagalog only when the account picks it.
- All user-facing strings go through `lang/en/*.php`; Tagalog lives in `lang/tl/*.php`. No Tagalog inside `lang/en`.
- A middleware sets `app()->setLocale($user->locale)` for signed-in requests. Queued emails use the recipient's locale.
- Theme setting replaces the device default; the navbar toggle still works and saves to the account.
- Turning off an email type never turns off security emails (password reset, set-password).
Permissions:
- A user can only change their own settings. Nobody can change their role, branch or another user's settings here.
- Tests: member, branch-admin, super-admin each save their own settings; guest redirected to login; user A cannot change user B; role/branch fields ignored (mass assignment).
Out of scope (v2): SMS/Messenger channel preferences, per-branch default language, admin editing another user's preferences.
Design note (2026-12-03):
- One screen `/settings`, one form, one "Save settings" button. Cards (1px border, `rounded-console`) with mono `.t-label` channel headers: CH 01 Language, CH 02 Appearance, CH 03 Emails, CH 04 Account (link to Profile, no duplicate form).
- Phone 360: one column, Save sticks to the bottom of the screen. Tablet 768: Language + Appearance side by side, Emails full width. PC 1280: cards left, Account side panel right.
- Options are large tap rows (44px+) with an LED dot (`signal`) when picked; emails are switches. Status line uses `aria-live`. Empty/error: inline field errors; a note with a Profile link when the profile master switch has turned all emails off.
- Links: top navbar (icon between sm and lg, word on PC; text row in the phone menu), member sidebar, admin sidebar + "More" sheet, Filament user menu.
Tasks: [[account-settings-tasks]]
Notes / decisions: requested by owner 2026-12-03 after seeing Tagalog text on the English dashboard.
