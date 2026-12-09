# Recovery email
Status: done (built, reviewed, review fixes applied 2026-12-09; full suite 2444 tests: 2442 pass, 2 skip, 0 fail; awaiting owner browser check + commit). Decisions: [[recovery-email-decisions]]
Phase: 7 (post-launch addition)
Goal: every account can add a second, verified "recovery email" so a password reset still reaches the person if they lose access to their main email. Admins must have one before they can use `/admin`.
Users: member | branch-admin | super-admin (visitors never see it)
Screens / routes:
- "Secure your account" 3-step page (new password if temporary, add recovery email, verify) shown by middleware after login when a step is due.
- Verify link page (success / expired / already used).
- Dashboard reminder card (members who skipped).
- Security section on the existing Blade `/settings` page (Filament user menu already links there): change, resend, remove recovery email, recent security events.
- Forgot password sends the reset link to the main email and the verified recovery email.
- Filament users list: recovery email column, "has recovery email" filter, "Clear recovery email" action.
Data changes (tables, columns):
- `users.recovery_email` string nullable unique; `recovery_email_verified_at` timestamp nullable; `pending_recovery_email` string nullable; `recovery_email_skipped_at` timestamp nullable. Not mass assignable (set with `forceFill` inside the module).
- New `security_events` table: id, actor_id (nullable FK users, null on delete), user_id (FK users, cascade on delete), action string, meta json nullable, ip string nullable, timestamps; index user_id. Small audit log, no package.
Permissions:
- A user manages only their own recovery email.
- Clear someone else's: super-admin any user; branch-admin only members of their own branch (Policy). Every clear writes a security event.
- Members may skip the step once; admins can never skip.
Module: `App\Services\AccountSecurity` (slice 2)
- `nextStep(User): ?string` returns `'password'`, `'recovery'` or `null`.
- `setPassword(User, string)`.
- `requestRecoveryEmail(User, string)`: stores as pending; the old recovery email stays active until the new one is verified.
- `resend(User)`: throws `ThrottleRequestsException` (1 per minute, 5 per hour).
- `verify(User, string $hash): bool` (single use).
- `skip(User)`: members once only, admins never.
- `clear(User $target, User $actor)`: policy checked, logs a security event.
- `resetRecipients(User): array`: main email + verified recovery email only.
Rules / decisions (owner approved 2026-12-09):
- `must_change_password` already exists (default false); stays true only for temporary passwords and the CLI super-admin.
- No 2FA now (Backlog). Admins reach `/admin` once their recovery email is verified.
- Recovery email must not equal the user's own main email or any user's main email; unique among recovery emails.
- Old recovery email stays active until the pending one is verified.
Out of scope: 2FA, SMS/Messenger recovery, recovery codes, Filament security pages beyond the users list action.
Slices:
1. Data: migration (4 user columns + `security_events`), `SecurityEvent` model, User casts + helper, factory states, test.
2. `AccountSecurity` module + notifications + branded mail header.
3. Middleware + "Secure your account" 3-step page + verify pages.
4. Dashboard reminder card + `/settings` Security section.
5. Forgot password to both emails + 3 per hour per email throttle.
6. Filament column, filter, clear action.
7. CLAUDE.md Security rules + MAIL docs + review + brain.
Tasks: slices above
Notes / decisions: [[temp-password]], [[account-settings]]

## Design note
- Phone 360px: one column, step indicator as mono `.t-label` (`STEP 2 OF 3`), one primary button full width, sticky at bottom.
- Tablet 768px: centered card, max width ~32rem.
- PC 1280px: same card centered on the guest layout; Security section sits in the settings main column.
- States: empty (no recovery email: "Add a second email so you can always get back in"), pending ("Check your inbox at ..." + resend with countdown), verified, error (taken/same as main), throttled (`aria-live` status). Light + dark via tokens only.

## Notes / decisions (slices 2-6, built 2026-12-09, "go all" run; judgement calls recorded here)
- Status: slices 1-6 built and tested, uncommitted on `feature/clean-platinum-theme` (the run was told not to switch branches; owner to move to `feature/recovery-email` or commit as chosen). Slice 7 (CLAUDE.md rules, MAIL docs, review, brain) still to do.
- Module `App\Services\AccountSecurity` as approved, plus `resendAvailableIn(User): int` (countdown on the inbox screen). Dependencies injected (RateLimiter, Gate, notification Dispatcher, Auth factory).
- Mail limits: `resend` 1 per minute + 5 per hour per user; `requestRecoveryEmail` counts toward the same 5 per hour (so a typo can be fixed at once, but mail cannot be flooded). Over the limit the forms show "Too many emails for now. Please try again in N minutes." (no raw 429 page).
- `verify` also refuses (and clears the pending email) if the address became another account's sign-in or recovery email meanwhile. Wrong hash / second click: 410 page "This link no longer works". Bad or expired signature: 403 from the `signed` middleware (branded error page).
- Verify page: "Continue" goes to the viewer's home (`HomeRedirect`: admins `/admin`, members `/dashboard`); signed out it says "Sign in". Not an automatic redirect, so the person sees the confirmation.
- `clear` also resets `recovery_email_skipped_at`, so the member is asked again at the next sign-in (they may skip once more).
- Policy `UserPolicy::clearRecoveryEmail`: branch-admin only for plain `member` accounts of their own branch (not self, not admins); super-admin via `Gate::before`.
- Security events logged: `password.changed`, `recovery_email.requested|verified|changed|skipped|cleared`. Emails in `meta` are masked (`App\Support\MaskedEmail`, `j***@gmail.com`).
- Middleware: `EnsurePasswordChanged` was rewritten in place (name kept so `bootstrap/app.php`, the Filament `authMiddleware` and `routes/web.php` stay unchanged). It now hard-blocks every page while `nextStep()` is not null (redirect to `security.setup`, Livewire/JSON 403), except setup routes, the verify link, logout (web + Filament), sitemap, robots. The old "temporary-password banner but pass through" for members is gone on purpose; `tests/Feature/Auth/ForcedPasswordChangeTest.php` was updated to the new behaviour.
- Old `/change-password` (`password.change`) now redirects to the setup page (flagged) or the profile; `password.change.store` kept for links, uses `AccountSecurity::setPassword`. `resources/views/auth/change-password.blade.php` is now unused (not deleted; ask before removing).
- Step 1 password rule: `Password::min(config ministry.password_min = 10)->mixedCase()->numbers()->uncompromised()` (HIBP range API; tests `Http::fake` it). Still asks for the temporary password first (same as before).
- Setup recovery POST is only accepted while the recovery step is due; later changes go through `/settings` (current password required).
- Factory default: users now get a verified recovery email (a fully set-up account), so existing tests keep modelling normal accounts; new states `withoutRecoveryEmail()`, and `withPendingRecoveryEmail()` now also clears any active one. `DemoUserSeeder` gives demo accounts a verified `recovery-<email>` so demo logins are not stopped (logins unchanged).
- Forgot password: `User::sendPasswordResetNotification` also sends an on-demand copy to the verified recovery email (link still carries the sign-in email via `QueuedResetPassword::$accountEmail`). New limiter `password-reset-email`: 3 per hour per lowercased email, on `POST /forgot-password` after `auth-attempts`; over the limit it answers with the same "If that email is registered..." message and sends nothing (no 429, nothing leaked).
- Mail header: only `resources/views/vendor/mail/html/header.blade.php` overridden: "COG Audio Ministry – Dasmariñas" (from `config('ministry.name')`/`subheader`). Text mails unchanged.
- Text in `lang/en/security.php` (English only; Tagalog falls back to English).
- Backlog (for brain-keeper to add to `brain/Tasks/Backlog.md`): 2FA for admins; Tagalog copy for `security.php`; remove unused `auth/change-password.blade.php`; "remove my recovery email" for the owner of the account; show recent security events in `/settings`.
- Owner before deploy: mail must work in production (admins cannot open `/admin` until they confirm a recovery email by link); set MAIL_* in `.env`, keep the queue worker running. Existing production admins will see the setup page on their next visit.

## Review fixes (2026-12-09, reviewer pass)
Fixed:
- `AccountSecurity::verify` is atomic: one DB transaction, row lock on the account, re-checks that the address is not another account's sign-in or recovery email (case-insensitive); a `UniqueConstraintViolationException` clears the pending email and returns false (no 500).
- `skip` (service and controller) does nothing unless the recovery step is the one due, so the single skip cannot be used up during the password step or after it is done (admins still get 403).
- The 410 "link no longer works" page never shows the pending address; the address (masked) is shown on success only.
- Setup step 2 now asks for the current password like `/settings`, except for 15 minutes after the user chose a new password in step 1 in the same session (`security.password_just_set`, used up by the first request). The view shows the field only when needed.
- Any first-time verified recovery email is announced to the sign-in email (`RecoveryEmailChanged` with `added: true`).
- `clear` mails the sign-in email and the removed address (`RecoveryEmailRemoved`, queued, encrypted, afterCommit, user text escaped).
- Named limiter `recovery-email` (6 a minute per user id) on settings add, setup add, resend and skip (the old `throttle:6,1,recovery-email` only set a key prefix).
- `VerifyRecoveryEmail` uses `AccountSecurity::LINK_MINUTES`.
- Resend limits count first with `RateLimiter::hit` and compare the returned count (atomic increment).

Accepted risks:
- Taken-email enumeration: the "already used by another account" error tells a logged-in user that an address exists. Accepted: accounts are invite-only, the user is signed in, and the routes are throttled.
- Link reuse after clear + re-request of the same address: a still-valid link for an address that is requested again works. Harmless, because only the mailbox owner holds the link.

## Security audit run-5 (2026-12-09)
- Scoped quick audit of PR #4 (https://github.com/Loucho09/cog-audio-ministry/pull/4): 0 confirmed findings.
- Fixed (commit eca6943):
  - Forgot-password limiter key: accented email variants share the 3/hour bucket (`Input::resetEmailThrottleKey`).
  - `POST /reset-password` answers unknown emails with the same expired-link text (no account enumeration).
  - Phone rules bail on array input.
- Break-glass added: `php artisan ministry:recovery-grace <email> --hours=N` (admins only, 1-72 h, default 24). Stored in the cache, logged as security event `recovery_email.grace_granted`, no web route. Via `AccountSecurity::grantAdminGrace()`.
  - Reason: deploy-time lockout flagged by the audit critic. Every existing admin hits the hard recovery gate; if mail fails, nobody reaches `/admin`.
- Still open from the audit: reset page has no `no-store` cache header; a branch admin can see the other branch admin's phone (per spec).
- Reports: `~/security-audit-skill/COG_AUDIO/run-5`.
