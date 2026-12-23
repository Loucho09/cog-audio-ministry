# Site unify and polish
Status: done (v1), 2026-12-23, branch claude/confident-ritchie-iqryvk, not merged
Phase: 7 follow-up (post-launch UX)
Goal: make the whole site feel like one carefully designed product. v1 brings every public page into the homepage's look and polishes it; v2 polishes the member area and `/admin` on the same shared style values.
Users: visitor (v1), member, branch-admin, super-admin (v2)
Screens / routes: see "Pages in scope"
Data changes (tables, columns): none
Permissions: none changed. No routes, policies, validation or business logic change.
Out of scope: new features, new content, new packages, Filament internals, emails, the Android app, the phone app shell behaviour (kept as is).
Tasks: [[site-unify-polish-tasks]] (written after this design is approved)
Notes / decisions: [[public-site-immersive-look]] (new decision, recorded on approval), [[homepage-immersive-3d]], [[clean-platinum-theme]], [[login-immersive-exception]]

## v1 result
Shipped:
- Shared tokens (`tokens.css`); one header and footer; `page-head`
- `/serve` editorial list; churches with featured main church; join form and thanks page
- Legal reading layout with "On this page"; calmer standalone error pages
- Nine guest pages on the immersive look
- Homepage: open chapters, gallery reveal, About shape kept clear of the figures
- Inner-page entrances, view-transition names, press and focus states

Audit (HEAD 522f6f3, before the final fix wave):
- Sweep clean on all public and guest pages, 360-1440, light and dark (axe at 390 and 1440 only). It missed a text glow on the `/join/thanks` button, sent to the fix wave.
- Lighthouse mobile perf medians: `/serve` 100, `/churches` 100, `/privacy` 100, `/join` 81 (CLS on font load, pre-existing).
- Final fix wave (commit e868189, 2026-12-23): /join layout shift fixed (CLS 0.405 → 0; the cause was the join card hidden until Alpine ran, not the font); Lighthouse mobile /join 100 and 100. Also: no text glow on the /join/thanks button, blue focus ring there, "Link copied" announced to screen readers, "Members area" label hidden on /verify/{code}, dead font preload removed from error pages. Small leftovers in [[Backlog]]: /join shows "Step  of 3" and an enabled Continue until the page script loads.
- `/` 76 before, 74.5 after (within local noise). Owner re-measures on production.
- Accessibility and best practices 100. SEO 69 locally only because robots blocks non-production.

## Why
Owner brief 2026-12-22 ("$100,000 premium cinematic experience"): lift the visual quality of the existing site without rebuilding it, keep its identity, content and features. The audit on 2026-12-22 (160 screenshots, phone/tablet/desktop, light/dark) found:

1. **Two sites in one.** `/` and `/login` use the immersive Platinum look (`x-immersive.layout`, `layouts/guest-immersive`). The other public pages (`/serve`, `/churches`, `/churches/{slug}`, `/join`, `/join/thanks`, `/privacy`, `/terms`) use `x-public-layout` with the older console navbar, a dark 12-link footer and plain white cards. A visitor clicking "Ways to serve" on the homepage lands in what looks like another site.
2. **Templated inner pages.** `/serve`: 5 identical cards, "NO EXPERIENCE NEEDED" repeated 5 times. `/churches`: 4 identical cards with "See COG …" pills. On desktop the content fills about half the width (left column on a 1440px screen). The footer is one 12-link column (very long on phones).
3. **Homepage**: strongest page, but every chapter sits in the same frosted panel (no rhythm), and the particle morph passes over the About figures ("04 churches served" label hidden).
4. **Member area**: consistent but heavy (Training: 10 locked lessons all saying "Opens after the orientation quiz", 11 rows of "NO SCORE YET").
5. **Style values scattered**: corner radius 6, 12, 14, 16, 20, 28px plus pills across 17 stylesheets (~15,800 lines); about 85 distinct font sizes; three parallel style systems (console, immersive, account Platinum).

## Goals
- One visual language across all public pages: header, footer, page opening, panels, buttons, form controls, motion.
- Every inner public page art-directed for its content (not a card grid by default).
- One set of shared style values (radius, type scale, spacing rhythm, elevation, motion timing) that all three stylesheet families read.
- Motion that carries meaning: page-to-page transitions, one entrance per section, hover/press/focus feedback. Reduced motion always respected.
- Phone layouts designed on their own (360px first), not shrunk desktop.
- v2: member pages and `/admin` adopt the shared values and get their densest screens lightened.

## Non-goals
- No new features, routes, data, copy rewrites or invented church facts. Existing copy may be trimmed where it repeats (e.g. the 5x "NO EXPERIENCE NEEDED" becomes one line), never replaced with new claims.
- No new Composer/NPM packages. Page transitions use the browser's built-in cross-document View Transitions (CSS `@view-transition`), which simply do nothing on browsers without it.
- No change to the console hero exceptions, the mixer simulator colours or the `/admin` Filament internals.

## Anti-goals (a failure even if it works)
- Gradients, gradient text, glass beyond the existing frosted panels, glows outside the approved hero/Join exceptions, purple/indigo, emoji, generic marketing copy.
- Motion added for its own sake, scroll-jacking, anything that delays reading the content.
- A public page that is slower than today: Lighthouse mobile must stay 90+ on inner pages and not drop on `/`.
- Breaking the phone app shell (`appShell` mode hides site menu and footer inside the Android/iPhone app) or the admin "View site as visitor" preview banner.
- Any regression in the 2,300+ Pest tests or the Playwright checks.

## Constraints
- Brand rules in `CLAUDE.md` stay, except the change recorded below. Colours stay theme tokens (Platinum `#E4E8ED`, panels `#F3F5F8`, blue `#0284C7`/`#0369A1`/`#0EA5E9`, navy dark `#0B1120`). Fonts unchanged (Schibsted Grotesk, JetBrains Mono, wordmark fonts only in the wordmark).
- Mobile first, 360px. Every new screen checked at 360, 390, 768, 834, 1024, 1440, light and dark (`docs/design/CLAUDE.md`: same-height cards and aligned buttons per row).
- Tailwind v3 (Breeze), Alpine, GSAP + ScrollTrigger + Lenis (desktop only), three.js only on `/`.
- Views stay plain Blade; no business logic moves into views.
- Owner reviews each slice; slices stay uncommitted until the owner says "commit" (anti-overwhelm protocol).

## Brand decision this design needs (owner approved the approach on 2026-12-22)
The immersive Platinum look, today allowed only on `/` and `/login` (plus forgot/reset password and Get the app via `guest-immersive`), extends to **every public page**: `/serve`, `/churches`, `/churches/{slug}`, `/join`, `/join/thanks`, `/privacy`, `/terms`, the error pages, and every remaining plain-card guest page: verify email, confirm password, change password, the secure-account setup steps (`security/setup/password`, `recovery`, `inbox`), `security/verified`, `security/email-confirmed` and the public certificate check `/verify/{code}` (owner, 2026-12-22: "include all of them"). Recorded as `brain/Decisions/public-site-immersive-look.md`. The console rules keep applying to the member area and `/admin` (v2 only aligns shared values there; it does not move them to the immersive look).

## Approaches considered
- **A. Unify, then polish (chosen by the owner).** One public look and one set of shared values first, then page-group polish. Fixes the biggest problem first; needs the brand decision above.
- B. Polish each look separately. Inside current brand rules, but the jump between homepage and inner pages stays.
- C. Page-by-page fixes, no shared cleanup. Fastest, but values keep drifting.

## The design

### 1. Shared style values (`resources/css/tokens.css`)
Add CSS custom properties. In v1 only the public stylesheets (`immersive.css` and the public parts of `app.css`) are rewired onto them; values that differ today snap to the nearest step. `console.css`, `mixer.css`, `account*.css`, `member-home.css`, `roster.css` and `admin-*.css` are not touched in v1 (they move in v2), so signed-in screens and the hero console simulator look the same after v1 (builder's call, 2026-12-22):
- **Radius:** `--r-xs 4px` (meter/LED details), `--r-sm 6px` (inputs, chips, console parts; equals `rounded-console`), `--r-md 12px` (panels, cards, sheets), `--r-pill 9999px` (buttons and pills, as on the homepage reference). Nothing else.
- **Type scale:** fluid steps `--fs-xs, -sm, -base, -lg, -xl, -2xl, -display` built with `clamp()`, used by `.t-label`, `.t-lead`, `.t-h2`, `.t-display` and the immersive headings. Body line length capped at ~68ch.
- **Spacing rhythm:** section padding `--sec-y` (clamp 64px → 128px), panel padding `--pad` (20px → 40px), one grid gutter.
- **Elevation:** `--e-0` hairline border only, `--e-1` resting panel, `--e-2` raised (sheet, menu, hover lift). No other shadows.
- **Motion:** `--t-fast 140ms`, `--t-base 240ms`, `--t-slow 600ms`, one ease-out curve and one spring-like curve; every animation uses them; `prefers-reduced-motion` sets them to 0 or a fade.
Tailwind config exposes the radius and elevation tokens so Blade classes and CSS agree.

### 2. One public chrome
- Extract the header and footer from `x-immersive.layout` into `x-immersive.bar` and `x-immersive.footer`, then render them from both `x-immersive.layout` (homepage) and `x-public-layout` (inner pages). `x-public-layout` keeps its full API (title, description, OG overrides, `appShell`, preview banner, `@stack('head')`), so the 7 pages that call it need no call changes. `x-site.navbar` and `x-site.footer` stop being used by public pages (kept on disk until v2 cleanup confirms no other user).
- Header on inner pages: same brand, same pills (theme, Log in, Join). Section links point to `/#about` etc. as today. The current page is marked (`aria-current`) where it has a link.
- Footer: one compact footer for the homepage and inner pages (wordmark, page links, "Back to top"), plus a contact block with the Facebook, Messenger and email links from `config/ministry.php` that `x-site.footer` shows today, so no page loses a contact route. Section links that today use `#contact` become `/#contact` off the homepage; Team shows only when featured (`App\Support\HomepageTeam`). On phones the links become a 2-column grid (builder's call, 2026-12-22).
- Background: inner pages get the Platinum/navy ground and the light 2D dust canvas used by `/login` (lazy, paused off-screen, off with reduced motion), not the three.js scene.

### 3. Page opening (`x-immersive.page-head`)
One component for every inner public page: mono kicker (`Ways to serve`, `Our churches`…), large display heading, a lead paragraph, an optional scripture line from config, an optional right-side slot. Asymmetric on desktop (heading left, slot right), stacked on phones. Entrance: heading lines rise in, kicker LED ticks on; reduced motion: no movement.

### 4. Page-by-page art direction (public, v1)
- **`/serve`**: an editorial list instead of 5 identical cards. Each role is a full-width row: number, role name in display type, one-line description, Apply and Share as icon+text actions on the right; on phones the actions sit under the text. "No experience needed" appears once, in the page opening. Hover/focus: row hairline brightens, arrow nudges.
- **`/churches`**: the main church as a large feature panel (logo, address, "Main church" mono label), the other three as a balanced row of equal panels; whole panel is the link (one focus ring), no separate pill buttons. Uses the existing map-of-light component where the homepage already does.
- **`/churches/{slug}`**: same page opening; details and services laid out like the homepage Services chapter.
- **`/join`** (3-step form): form panel uses the shared radius and controls; the stepper becomes the mono hairline progress used on the homepage; the disabled "Continue" stops looking washed out (clear disabled style with a hint of why). Field errors appear inline with a short shake-free highlight; success screen gets the same entrance as page openings. Form logic, validation and honeypot unchanged.
- **`/join/thanks`**, **`/privacy`**, **`/terms`**: long-form reading layout (68ch column, sticky mono table of contents on desktop for the legal pages).
- **Error pages** (`errors/layout`): same chrome-less Platinum ground, big mono status code, one sentence, two actions (Home, Go back).
- **Guest pages** (verify email, confirm password, change password, the three secure-account setup steps, the two verified/confirmed pages, the certificate check): move to the existing `guest-immersive` variant like login (`:immersive="true"` on `x-guest-layout`). Forms, validation and the secure-account gate are unchanged.

### 5. Homepage polish
- Rhythm: not every chapter is a panel. Statement chapters (Hearing, Praise) become open type on the ground; data chapters (Services, Churches, Join) keep panels. Alternating alignment stays deliberate (left / right / full).
- Fix the particle morph covering the About figures (keep the shape clear of the text column, or lower its opacity behind text).
- Gallery: images reveal with a clip-path wipe once, captions slide in; lightbox keeps keyboard support.
- No new chapters, no new copy.

### 6. Motion and interaction (public)
- Page transitions: `app.css` already enables `@view-transition` with a root fade for the whole site (member pages included) and the theme toggle has its own wipe (`theme-wipe.css`). v1 keeps that rule and only adds named shared elements (header, page heading) on public pages, so moving between public pages feels continuous; member pages and the theme wipe behave as today. Off with reduced motion.
- One entrance per section (GSAP on desktop, CSS on phones), never on content above the fold that is needed to read the page.
- Buttons: press state (slight scale down), loading state uses the existing `x-spinner`, focus ring is the blue 2px ring everywhere.
- Touch targets 44px minimum; no hover-only information.

### 7. v2 (after v1 is merged): member area and `/admin`
- Member pages and roster adopt the shared radius/type/elevation values (the account Platinum look stays).
- Training: locked lessons collapse into one "Opens after the orientation quiz" group; empty score rows become one line until a score exists.
- Dashboard, notifications, settings: spacing and type cleanup on the same scale.
- `/admin`: provider skin reads the shared values; Filament internals untouched.
- v2 gets its own short task list after v1 lands.

## Checks for every slice
- `php artisan test` and `./vendor/bin/pint` pass.
- Playwright screenshot sweep (360, 390, 768, 834, 1024, 1440; light and dark) with no horizontal overflow and no console errors; owner sees the before/after sheets.
- axe check on changed pages; Lighthouse mobile 90+ on changed public pages.
- `reviewer` run before the owner check.

## Left to the builder
Exact clamp values, how each existing stylesheet maps onto the tokens, component prop names, the dust-canvas reuse mechanism, the GSAP timelines, and the order of the CSS clean-up, as long as the slices stay at about 5 files each.
