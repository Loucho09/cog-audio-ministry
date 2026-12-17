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

## Set password motion (2026-12-17, owner asked; built, uncommitted for the owner's check)
Owner video reference: a password field that "breaks" on weak passwords. Adapted to the Platinum look on `/reset-password/{token}` (reset and invite set-password) only.
- The login's password motion now also runs on the new password field. The line under the field and the input border are red (`--im-live`) while a rule is missing and blue (`--im-accent`) once all pass. "Almost there" is red too: a red-blue mix read muddy. No green.
- Submitting a weak password stays on the page: the dots fall onto the red line, it tilts and they slide off, the field empties and the tip ("Weak · Use at least 10 characters.") stays. The server rules are unchanged and still checked.
- A strong password: the dots gather into the spinning ring, then the normal post. No "Account created" check (it would need a JSON reply from the reset controller).
- The curved strength bar was removed; the line replaces it. Strength state moved to the form's `x-data`.
- Not on secure-your-account, change password or settings (console look; no glass or glow there).
- Tests: two new cases in `tests/Feature/Auth/PasswordPagesImmersiveTest.php`. Not run in the cloud container (PHP 8.3 there; the project needs 8.4). Checked in Chromium at 360, 768 and 1280 px, light and dark.
- 2026-12-17 refinement (owner): the wrong/weak-password slide is now slower (about 5.5 s) and the red line acts like a loose string (SVG path, spring-follow points): its left end lifts into the empty field, it hangs in a soft curve, each dot presses a small travelling dip. The string never goes below its resting line, so it never touches the text under the field. Applies to the login too (shared code).
- 2026-12-17 typing motion (owner: "copy that animation when its typing", from the reference video): on the set-password field (data-level, not reduced motion) the browser's own dots are hidden and drawn dots sit exactly in their places (dot width measured per browser; follows the input's sideways scroll, so caret and selection stay right). A new character shows for a moment, shrinks to a small muted dot, then grows to a full dot; the plain character is removed from the page when its animation ends. While there is text the line becomes a curve: ends lifted to the field's bottom edge while a rule is missing (red), pulled straight once all pass (blue), a small spring pluck per key; it never goes below the resting line, so it keeps its gap above the text under the field. Show password and reduced motion keep the browser's own text. Login is unchanged. Code: `typedMotion` in `resources/js/immersive/password-motion.js`, "Set password typing" block in `immersive.css`.
- 2026-12-17 string break (owner picked dots "G" from the choices page, then asked to recreate the video's breaking field): set-password only. Typing: a new dot pops in and the dots before it ripple (no plain letter is shown any more). The field's bottom edge is a string held at both ends; it sags with the weight of a weak password (more with each key, a small pluck per key) and pulls straight and blue when strong. Weak save: the string's right end drops, the dots fall out of the field one by one (front dot first), land on the string and slide down it under gravity, pressing small dips, then fall off the end and fade (about 3.5 s), and the string springs back. The field has 22px of room under it (`.imm-login-field:has(.imm-login-input[data-level])`), and the string and dots stop 4px above the text under the field. Login keeps its own slide. Code: `typedMotion` (returns `breakOff`) in `resources/js/immersive/password-motion.js`, "Set password typing" in `immersive.css`.
- 2026-12-17 ticks (owner picked "Line 6: Ticks" from the line choices): while typing, 12 short ticks under the set-password field light up one per character (red while weak, blue when strong); the sagging line while typing is gone. On a weak save the ticks join into the red string, which tilts down to the right; the dots slide off it in about 3 s (phone) to 3.5 s (desktop), then the string springs back into grey ticks. Still stops 4px above the text under the field.
