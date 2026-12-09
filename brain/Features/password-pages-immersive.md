# Password pages immersive
Status: in progress (commit 151b6dd on `feature/clean-platinum-theme`, pushed to PR #2, not merged; owner merges and smoke tests on a phone)
Phase: 7
Goal: give the forgot password and reset password pages the same immersive Platinum layout as `/login`, keep all backend behaviour, and add a favicon to every layout.
Users: visitor, member, branch-admin, super-admin (password reset and invite set-password).
Screens / routes:
- `/forgot-password`: "Forgot your password?" form. After send: "Check your email" state, "Send again" button, "← Back to log in".
- `/reset-password/{token}`: "Choose a new password". Invite variant keeps "Set your password".
Data changes: none.
Permissions: unchanged (guest pages; signed-in users redirected as before).
Shared pieces:
- `resources/views/components/immersive/password-field.blade.php` (new): show/hide, Caps Lock warning, error wiring. Used by the login page and both password pages.
- `resources/views/components/site/favicons.blade.php` (new): favicon.ico, favicon-32.png, apple-touch-icon.png. Included by `layouts/guest`, `layouts/guest-immersive`, `layouts/app`, `components/admin-layout`, `components/public-layout`, `components/immersive/layout`, `errors/layout`, `filament/head`. Not added to `dev/kit` and `equipment/labels` (print).
- `resources/css/immersive.css`: login block extended. `.imm h2` made the alert heading too big; now scoped as `.imm .imm-login-alert-title`.
- `lang/en/auth.php`: new copy keys.
Backend: unchanged. Token and field names unchanged.
Accessibility: same error wiring as the login (aria, focus on error).
Tests: `tests/Feature/Auth/PasswordPagesImmersiveTest.php`. Full suite 2,375 passed, 2 skipped.
Review: reviewer pass, no must-fix issues.
Visual decision: [[clean-platinum-theme]] (H Platinum, `#E4E8ED` page, `#F3F5F8` panels).
Out of scope:
- Confirm and verify pages, change-password (not redesigned here).
- Live region on the reset page announces "passwords match" on every keystroke (see [[Backlog]]).
- Unique error ids for the reset page's two password fields are not tested yet (see [[Backlog]]).
Manual checks:
- Local browser: use the `app-local` entry in `.claude/launch.json` (APP_ENV=local, APP_URL=http://127.0.0.1:8011, MAIL_MAILER=log, QUEUE_CONNECTION=sync). The local `.env` has APP_ENV=production and SMTP mail.
- Owner: smoke test favicon, forgot password and reset email on a phone after merge.
Tasks: [[Backlog]] (Password pages follow-ups)
Notes / decisions: [[clean-platinum-theme]], [[login-immersive-exception]], [[login-immersive]], [[brave-theme-crash-fix]]
