# Account settings
Status: built (v1, 2026-12-03) on `feature/account-settings`, in `qa/full-check`, NOT merged to main (owner merges; after [[admin-dashboard-mix]])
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

Built (v1, 2026-12-03):
- Module `App\Services\AccountSettings` ([[account-settings-interface]]); migration [[account-settings-migration]]; Tagalog scope and TODOs [[tagalog-strings]].
- `SettingsController` + `UpdateAccountSettingsRequest`, view `resources/views/settings/edit.blade.php`, routes `settings.edit` / `settings.update` (PATCH, also JSON for the navbar toggle).
- `SetUserLocale` middleware (web group), `User::preferredLocale()` for queued emails, `lang/tl/{settings,terms,mail_text}.php`, `lang/tl.json`.
- Email types: duty (DutyAssigned, DutyDeclined), swaps (DutySwapUpdated), reminders (DutyReminder, GearReturnReminder), announcements (AnnouncementPosted). Profile master switch still applies. Security emails and NewJoinApplication always sent.
- Theme: account theme applied before paint (`x-site.theme-script`); navbar toggle saves it when signed in.
- Tests: `tests/Feature/Settings/*`.
- Follow-ups: Backlog "Account settings v2 follow-ups".

Reviewer round (2026-12-03):
- Reviewed b9bb746..aa891bd: no must-fix. Fixes in commit 42dcb01:
  - DutyDeclined and GearReturnReminder emails use lang `mail_text` keys (no hardcoded English).
  - `SetUserLocale` registered as Livewire persistent middleware.
  - Theme sync only when the account value changed; a failed save keeps the local choice ([[theme-sync-account]]).
  - Navbar toggle reads CSRF from meta and checks `res.ok`.
  - Email type switches disabled when the profile master switch is off.
  - Reminders hint uses `config('ministry.reminders.soon_hours')`.
  - New tests added. Full suite: 1777 passed, 1 skipped.
