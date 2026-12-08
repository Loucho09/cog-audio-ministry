Redesign the login page (`/login`) to match the homepage's immersive theme.

Visual target: `docs/design/login-immersive/login.html` (static mockup, approved by me). Open it first.
I approve extending the homepage immersive 3D exception (`brain/Decisions/homepage-immersive-3d.md`) to `/login` only.

Rules:
- Work on branch `feature/login-immersive`. Do not commit, switch branches or merge. Leave changes uncommitted so I can review them.
- No new Composer/NPM packages.
- Use the `feature-lead` subagent to build, then `reviewer`, then `brain-keeper`.

Look (match the mockup):
- Reuse the live homepage's tokens, classes and JS (`resources/js/immersive/`, homepage Blade views): cream/gold light mode, near-black #04060C dark mode, gold accent, frosted panel (16px radius), pill inputs and pill buttons, solid primary button.
- Desktop (lg+): left side has a "MEMBERS AREA" mono label, the COG (`font-logo`) / Audio (`font-script`, gold) wordmark, and the verse "Sing to him a new song; play skillfully, and shout for joy." (Psalm 33:3), decorative and aria-hidden. Right side is a frosted panel with h1 "Welcome back", the lead "Log in to see your duties, schedule, and announcements.", the form, and a footer "Not a member yet? Apply to join the team" linking to the homepage join section.
- Phone: small centered wordmark on top, verse hidden, full-width panel. Must work at 360px.
- Background: drifting gold dust plus a soft cross of light. Reuse the homepage scene or poster if cheap; otherwise use a small lazy-loaded 2D canvas loaded only on login. Respect reduced motion, pause when the tab is hidden, and make sure the form renders without JS (no LCP hit).
- Top bar: real logo `public/images/logo.png`, name and subheader from `config('ministry.*')`, the existing shared theme toggle, and a "← Home" pill.
- No small label above the h1.

Keep all current login behavior from `resources/views/auth/login.blade.php`, restyled: session status alert, throttle alert with countdown, email errors without the throttle text, aria-invalid/aria-describedby, show/hide password, caps-lock live region, remember me, forgot password link, `data-submit-guard`, loading text on the button, autofocus/autocomplete. AA contrast in both themes, gold focus rings, 44px+ touch targets.

Layout: `resources/views/layouts/guest.blade.php` has a `split` prop used only by login. Replace it with a clean `immersive` variant. The other auth pages (forgot/reset/confirm/verify/change-password) must look exactly as before; they are out of scope.

Done when:
- `php artisan test` passes, `./vendor/bin/pint` is clean, and `npm run build` works.
- A Pest feature test checks that GET /login shows "Welcome back" and the join link, and that the error/throttle messages still render.
- It has been checked at 360px and on desktop, in light and dark.
- `brain/` is updated: a decision note extending the exception to `/login`, plus a feature spec at `brain/Features/login-immersive.md`.
- You tell me the files changed and anything you could not verify.
