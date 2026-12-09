# Login immersive
Palette superseded 2026-12-09 by [[clean-platinum-theme]] (cream/gold colours below are no longer used).
Status: in progress (built on `feature/login-immersive`, uncommitted; awaiting owner review)
Phase: 7
Goal: give `/login` the immersive look approved for the homepage (cream/gold light, #04060C dark, gold accent, frosted panel, pill controls, gold-dust canvas). Keep all login behaviour.
Users: member, branch-admin, super-admin (log in); visitor (sees the page).
Screens / routes: `/login` only. Other auth pages keep the console look.
Data changes (tables, columns): none.
New config: `ministry.scripture.login` (Psalm 33:3) in `config/ministry.php`.
New lang strings: `auth.login.*` in `lang/en/auth.php`.
Files:
- `resources/views/layouts/guest.blade.php` (`split` prop replaced by `immersive`)
- `resources/views/layouts/guest-immersive.blade.php` (new)
- `resources/views/auth/login.blade.php`
- `resources/css/immersive.css` (scoped `.imm-login*`)
- `resources/js/immersive/login-dust.js` (new, lazy 2D canvas, about 2.35 kB)
- `resources/js/app.js`
- `config/ministry.php`
- `lang/en/auth.php`
- `tests/Feature/Auth/LoginImmersiveTest.php` (7 tests, new)
- `tests/Feature/Settings/LocaleTest.php` (assertion tweak)
- Mockup: `docs/design/login-immersive/login.html`
Permissions: unchanged. Guests only; signed-in users are redirected as before.
Behaviour kept: status messages, throttle countdown, aria labels, show/hide password, caps lock warning, remember me, forgot password link, submit guard.
Deviations from mockup: darker input borders (3:1), 2px gold focus outline, panel slides only (no fade, LCP), smaller phone wordmark, verse hidden at 600px and below, "Forgot your password?" text kept, caps-lock text only, error red = LIVE red token.
Verified: axe 0 violations; no horizontal scroll at 360px; 44px touch targets; light and dark at 360, 768 and 1440px; render without JS.
Not verified: dust animation with motion on; real phone and Safari; throttle alert screenshot (covered by Pest).
Out of scope: other auth pages (forgot, reset, confirm, verify, change-password, set-password); three.js scene on login; hardcoded English aria labels (see [[Backlog]]).
Tasks: [[Backlog]] (Login immersive follow-ups)
Notes / decisions: [[login-immersive-exception]], [[homepage-immersive-3d]]
