# Join modal fix and full-site audit
Status: done (pushed 2026-11-30 with owner approval; Lighthouse mobile perf below 90, tracked in Backlog Phase 7)
Phase: 1 (homepage maintenance; Phase 1 follow-up on branch `homepage-hero-redesign`, 2026-11-30)
Goal: make the Apply / Join sheet work on phones and tablets (it sat below the screen at 390px), tighten mobile validation and tap targets, and run a full-site audit. Pushed 2026-11-30.
Users: visitor (public join form), branch-admin and super-admin (checked for 403 on /admin only)
Source brief: `C:\Users\Loucho\Downloads\cog-hero\fix-apply-modal-and-audit.md` (outside the repo; not copied here)

Screens / routes:
- `/` homepage Join us: Apply sheet (phone and tablet), inline card (desktop)
- `/join` form (no JS: unchanged)
- Navbar mobile menu (now with backdrop and scroll lock)
- Member dashboard (`/dashboard`) and Filament `/admin` only for the 403 check

## Root cause (confirmed with Playwright)
- `.signal-wrap > section:not(:first-child) { content-visibility: auto }` below 1024px (`resources/css/app.css`) applies layout containment.
- Containment makes `#join` the containing block of its `position: fixed` sheet and backdrop.
- At 390x844 the panel sat at y=917 (below the screen); the backdrop started at y=94 and was 1302px tall.
- Computed `contain` reads "none", so a walk up the ancestors for transform, filter or contain found nothing. Turning content-visibility off on `#join` alone fixed it.

## Fix (what changed)
- `resources/js/join-form.js`: below 1024px the host (backdrop + panel) moves to the end of `<body>`; from 1024px it moves back to a comment anchor. The move runs after Alpine's first `$nextTick` (a node moved before its children are bound is never bound).
- Elements are cached in a closure, because `$refs` resolves from the handler's element and breaks for moved nodes.
- Phone (<768px): bottom sheet, 90dvh, safe-area padding, drag handle, swipe down more than 80px closes, slide animation. Opacity only with reduced motion.
- Tablet (768-1023px): centred dialog, `min(560px, 92vw)`, 85dvh.
- Desktop (1024px+): inline card, unchanged.
- `resources/js/scroll-lock.js` (new, shared): token-based, sets html and body `overflow: hidden`, restores scroll, sets inert on siblings. A body class pauses Lenis. Alpine magic `$scrollLock` is used by the navbar menu.
- `visualViewport` keeps the sheet above the on-screen keyboard. Viewport meta gets `interactive-widget=resizes-content`. No autofocus on touch devices.
- Sticky footer and full-width buttons on phones.
- Role chips are now `<button aria-pressed>`: they preselect the role and open the form on every size.
- Placeholder "e.g. 0917 123 4567" at muted/60 (owner asked for it; see decision item f).
- PH mobile validation (09XX XXX XXXX or +63 9XX XXX XXXX) on the client and in `app/Http/Requests/StoreJoinApplicationRequest.php` (regex with the D flag), with a clear message.
- `tailwind.config.js` z-index tokens: `menu-backdrop` 40, `header` 50, `modal` 60. The gallery lightbox uses `z-modal`.
- Mobile menu: teleported backdrop, scroll lock, closes at xl.

## Audit fixes
- Light `--color-muted` #64748B -> #5B6B80 (was 4.23:1 on #EEF2F7; now 4.84:1).
- Duty-status pill "Assigned" tint `primary/10` -> `primary/5` (was 4.44:1; now passes).
- Footer links `min-w-11`.
- Dashboard Facebook link `min-h-11`.
- `/join` heading order: the form title is an `h2` on `/join` and an `h3` in the homepage section (was an `h3` directly under the page `h1`).
- `tests/Feature/HomepageJoinFormTest.php` updated for button chips.
- `tests/Feature/Join/JoinFormTest.php` adds PH number cases.

## Results
- Pest full suite: 1077 passed, 1 skipped. Join tests rerun after the final change: 65/65.
- Pint: pass.
- `npm run build`: OK (only a Vite PLUGIN_TIMINGS info notice).
- `npm audit`: 0 vulnerabilities.
- `composer audit`: clean after the Symfony update (see [[symfony-security-patch-2026-11-30]]).
- E2E `tests/e2e/join_modal.py`: 103/103 (390x844, 768x1024, 1440x900; light and dark). See [[e2e-python-playwright]].
- Theme, orientation, reduced-motion, no-JS and nav-offset checks: 49/49.
- Hero console audio check (`audio_check.py`): 106/106.
- Full-site audit (7 viewports x 2 themes; public, member and admin routes): no horizontal overflow, no console errors or warnings, no failed requests, member gets 403 on `/admin`, load CLS 0.
- Lighthouse 12, mobile, local `php artisan serve` (scores: Perf / A11y / BP / SEO):
  - `/`: 41 / 97 / 100 / 92. Baseline without the join-modal changes: Perf 40 (pre-existing). LCP 4.7s, TBT about 3.5s.
  - `/join`: 80 / 98 / 100 / 100 (TBT 220ms).
  - `/login`: 88 / 100 / 100 / 66 (SEO 66 expected: auth pages are noindex on purpose).
  - Perf is below the 90 target. Owner approved pushing anyway. Perf work is in Backlog Phase 7 ([[Backlog]]).

## Push
- Pushed 2026-11-30 with owner approval, despite Lighthouse perf below 90.

## Open decisions (parked in [[Backlog]])
Each has a one-line recommendation in the Backlog.
- a. Symfony security update: done 2026-11-30.
- b. Phone section rhythm: every section boundary is 192px (py-24 top and bottom), which is the reported "200px gap". Tightening means changing the CLAUDE.md py-24 rule.
- c. "Meet the head" wording: change to "Meet the team lead"?
- d. Hero volunteers pill is 32px tall on phones by design (`console.css` `.hero-dock .hero-pill`) to fit the dock. Below 44px.
- e. Hero console MUTE/SOLO/EQ keys ~33x15px. Already in Backlog as the MUTE/SOLO tap-size item (linked, not duplicated).
- f. Placeholder at 60% opacity is below AA (owner asked for it).
- g. AVIF for gallery (WebP srcset already present).
- h. Desktop gallery pin (ScrollTrigger `pin: true`, start `top 96px`) is reported by Chrome as a 0.83 layout shift twice while scrolling (field CLS about 1.7). No visible jump; load CLS is 0.
- i. Filament `/admin` controls under 44px (vendor UI).

## Coverage notes
- Contact section has no form (only mailto and Messenger), so form checks cover Apply only.
- The brief's `audio_test.py` targets a standalone reference page. The app equivalent `audio_check.py` was run instead.

Tasks: [[join-applications]] (form behaviour), [[homepage-full-improvement]] (parent feature), [[Backlog]] (parked items)
Notes / decisions: [[e2e-python-playwright]], [[menu-breakpoint-lg]], [[homepage-full-improvement-decisions]], [[hero-controllable-console]], [[symfony-security-patch-2026-11-30]]
