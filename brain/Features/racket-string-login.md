# Racket string login and first password
Status: in progress (PR open, owner review pending)
Phase: 7 (post-launch UX)
Goal: the login card and the "choose your own password" step get the owner's "racket string" password interaction (brief 2026-12-17).
Users: member, branch-admin, super-admin (login); new accounts with a temporary password (first password step)
Screens / routes: `/login` (`auth/login`), `/security/setup` step 1 (`security/setup/password`). There is no open signup, so step 1 is the "register" page of the brief.
Data changes: none.
Permissions: unchanged. Login throttling, remember me, validation messages and the "Secure your account" gate stay as they were.
Out of scope: reset password, profile password form, forgot password (they keep their current look and the 10-character rule).
Tasks: one PR.
Notes / decisions: [[racket-string-decisions]]

## How it works
- Card: one centred card (`.rk-card`, `resources/css/immersive.css`) on a blurred, dimmed photo of the app console (`.rk-bg`). The layout flag is `<x-guest-layout immersive racket>`; it drops the wordmark, the verse and the dust canvas.
- Field: `components/immersive/racket-password` + Alpine `racketField()` in `resources/js/immersive/racket-field.js` (own chunk, card is `x-ignore` until it loads).
- The string is one SVG quadratic path along the input's bottom edge. The real input text is transparent; one dot per character is drawn from the length only.
- Hints (first password only): empty "15+ characters, like 3 words", weak "Add N more words", common pattern, strong. Strength is UX only (`strengthOf`, tested in `tests/js/racket-strength.test.mjs`).
- Fail ("thrown out"): too short or a common pattern (before sending), or a 422. Pull back, release, the dots fly off; the input clears and shakes; the reason shows in the aria-live hint.
- Success ("caught"): only after the server answers `{redirect}`. Smile, curl into a ring, check, circle reveal, then redirect.
- Reduced motion: no physics or morphs; hint text and a quick check only.
- Server: `/login` with `X-Login-Confirm` + `Accept: application/json` answers `{redirect}` or Laravel's 422 JSON. Step 1 answers `{redirect}` to JSON requests. Without JS both forms post normally.
- Logout: the page fades out 300ms before the post (`resources/js/app.js`); the card fades in on load.
- Removed: `password-motion.js`, `login-confirm.js` and their CSS (the old login dots and "Signed in" button).
