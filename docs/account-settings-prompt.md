# Prompt 3 of 3: Account settings (members + admins)

Start ONLY after `feature/admin-dashboard-mix` is merged into main.

Read CLAUDE.md, brain/00-Index.md and brain/Features/account-settings.md. Follow the anti-overwhelm protocol.

## Step 0
1. `git checkout main`, `git pull` is NOT needed (local only). Create branch `feature/account-settings`.
2. `php artisan optimize:clear`.

## Goal
One Settings page at `/settings` for every signed-in account: member, branch-admin, super-admin.
- Language: English (default) or Tagalog.
- Appearance: Device / Light / Dark.
- Email notifications on/off per type: duty assigned, swap/cover requests, reminders, announcements. In-app notifications always on. Security emails (password reset, set-password) always on.
- Account: link to the existing profile page (name, email, password). Do not duplicate it.

Links: "Settings" in the member sidebar and phone menu; in the admin dashboard and the Filament user menu.

## Before coding (wait for my OK)
1. Propose the module interface, e.g. `AccountSettings` with `for(User)`, `update(User, array)`, `wantsEmail(User, string $type)`. Return types, errors, where the seam is.
2. Show the migration plan: `users.locale` (default `en`), `users.theme` (default `system`), `users.notification_prefs` (json, nullable). No existing data changes.
3. Show the list of strings that need a Tagalog version in `lang/tl/`. Never invent church facts; if a Tagalog wording is unsure, mark it TODO for me to check.

## Rules
- English is the default everywhere. No Tagalog inside `lang/en/`.
- Middleware sets the app locale from the signed-in user. Queued emails use the recipient's locale.
- Navbar theme toggle saves to the account when signed in.
- Notification classes ask `AccountSettings::wantsEmail()` before adding the mail channel.
- Users change only their own settings. Role, branch and other users are never editable here (Form Request + `$fillable`).
- Works on phone, tablet, PC and in light + dark mode. Console design rules from CLAUDE.md.

## Tests (Pest, per role)
- member, branch-admin, super-admin: open `/settings`, save each section, see it applied (locale, theme, email off = no mail sent).
- guest: redirected to login.
- user A cannot change user B.
- posting `role`, `branch_id` or `is_admin` is ignored.
- security emails still sent when all email prefs are off.

## Slices (5 files or fewer each)
S1 migration + model casts + `AccountSettings` module + tests.
S2 `/settings` page (Blade) + Form Request + controller + links in member and admin menus.
S3 locale middleware + `lang/tl/` strings + email locale.
S4 notification prefs wired into notification classes + theme toggle saves to account.
S5 polish phone/tablet/PC, reviewer, fix, brain-keeper.

Run `php artisan test` and `./vendor/bin/pint` before each commit. No push, no merge, no new packages.

## Final result
- Every account has a Settings link. English by default.
- Picking Tagalog switches the whole member area and that user's emails to Tagalog.
- Theme choice follows the account across devices.
- Turning off an email type stops those emails only.
- All role tests pass. Brain updated (spec status, Roadmap, decision note).
