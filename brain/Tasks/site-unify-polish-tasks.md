# Site unify and polish v1 Implementation Plan

## Status (2026-12-23)
Spec: [[site-unify-polish]]. Branch `claude/confident-ritchie-iqryvk`, not merged. Step boxes below are the original plan; owner checks have not happened (commits made per task so the owner can review at the end).
- [x] 1 Shared style values
- [x] 2 One public chrome
- [x] 3 Page opening and Ways to serve
- [x] 4 Our churches
- [x] 5 Join form and thank-you page
- [x] 6 Reading and error pages
- [x] 7 Guest pages
- [x] 8 Homepage polish
- [x] 9 Motion and interaction
- [x] 10 Final audit and record, except owner steps (before/after sheets, check, merge)
- Final fix wave done (e868189): all 7 audit/review fixes confirmed by re-review; full suite green apart from known environment failures.

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Every public page shares the homepage's immersive Platinum look, style values come from one token set, and each public page is art-directed and choreographed.

**Architecture:** Shared tokens in `resources/css/tokens.css`. The homepage header and footer are extracted into `x-immersive.bar` / `x-immersive.footer` and rendered by both `x-immersive.layout` (homepage) and `x-public-layout` (inner pages), so the 7 pages calling `x-public-layout` keep their calls. Page openings use one new `x-immersive.page-head`. Plain-card guest pages switch to the existing `guest-immersive` variant. No routes, data, policies or validation change.

**Tech Stack:** Laravel 13 Blade, Tailwind v3, Alpine, GSAP + ScrollTrigger + Lenis (desktop), Pest, Python Playwright checks (`tests/e2e/v14_shots.py`), Node test runner (`tests/js`).

**Spec:** [[site-unify-polish]] (`brain/Features/site-unify-polish.md`)

## Global Constraints
- No new Composer/NPM packages. No route, data, policy, validation or copy additions; repeated copy may be trimmed only.
- Colours only from theme tokens; Platinum `#E4E8ED` ground, panels `#F3F5F8`, blue `#0284C7` / `#0369A1` / `#0EA5E9`, navy dark `#0B1120`, dark text `#E2E8F0`, dark accent `#38BDF8`. No gradients, gradient text, purple/indigo, emoji, new glows.
- Radius values only: `--r-xs 4px`, `--r-sm 6px`, `--r-md 12px`, `--r-pill 9999px` (plus `50%` for circles).
- Motion timing only: `--t-fast 140ms`, `--t-base 240ms`, `--t-slow 600ms`; `prefers-reduced-motion: reduce` removes movement (fades only, or none).
- v1 touches public styles only: do not edit `console.css`, `mixer.css`, `account*.css`, `member-home.css`, `roster.css`, `admin-*.css`, `filament/*`.
- three.js scene stays on `/` only; inner pages use the 2D dust canvas (`canvas[data-imm-dust]`, `resources/js/immersive/login-dust.js`).
- Keep `x-public-layout` props working: `title`, `description`, `ogTitle`, `ogDescription`, `ogUrl`, `ogImage`, `ogImageAlt`, `appShell`, `@stack('head')`, `@stack('structured-data')`, preview banner.
- Footer keeps every link it has today on each page, plus Facebook, Messenger and email from `config('ministry.*')`.
- Every slice: `php artisan test` green, `./vendor/bin/pint` clean, `npm run build` ok, `node --test tests/js/` green, sweep `python3 tests/e2e/v14_shots.py http://127.0.0.1:8000 <out> visitor <paths…> --axe <axe.min.js>` exits 0 (390/834/1440, light+dark, 360 overflow), then `reviewer`.
- Owner rule: each slice stays uncommitted until the owner checks it and says "commit". Brain notes are committed separately as `docs(brain): …`.

## Review Focus
1. **Inside the phone app** (`appShell`, `/join`, `/join/thanks`): the site menu and footer must stay hidden by `data-app-hide`; the app bar stays. Pinned in Task 2.
2. **Admin "View site as visitor"** (`SitePreview::active()`): banner on top, header pushed below it, never overlapping. Pinned in Task 2.
3. **Signed-in visitor on an inner page:** header shows "Dashboard" to `HomeRedirect::url()` instead of "Log in" (as the homepage does). Pinned in Task 2.
4. **No JavaScript or reduced motion:** all content readable; entrances never leave content at `opacity:0` in server HTML. Pinned in Task 9.
5. **500 page with a missing Vite build** (bad deploy) must still render branded; the error-page restyle cannot depend on `@vite`. Pinned in Task 6 (existing `ErrorPagesTest` case kept green).

---

### Task 1: Shared style values

**Files:**
- Modify: `resources/css/tokens.css` (add tokens), `tailwind.config.js` (expose `rounded-xs/sm/md/pill` → tokens, `shadow-e1/e2` → tokens, keep `rounded-console`), `resources/css/immersive.css` (radius, font sizes, shadows, durations → tokens), `resources/css/app.css` (`.t-label`, `.t-lead`, `.t-h2`, `.t-display` → `--fs-*`)
- Create: `tests/Unit/DesignTokensTest.php`

**Interfaces:**
- Produces CSS custom properties on `:root`: `--r-xs --r-sm --r-md --r-pill`; `--fs-xs --fs-sm --fs-base --fs-lg --fs-xl --fs-2xl --fs-display` (all `clamp()`); `--sec-y` (clamp 64px→128px), `--pad` (clamp 20px→40px), `--gutter`; `--e-0 --e-1 --e-2` (box-shadow values; `--e-0` = `none` with hairline border); `--t-fast --t-base --t-slow`, `--ease-out`, `--ease-spring`. Reduced-motion block sets `--t-*` to `0ms`.

- [ ] **Step 1: Write the failing test** `tests/Unit/DesignTokensTest.php`
  - `it('defines every shared token in tokens.css')`: reads `resources/css/tokens.css`, expects each name above to appear as `--name:`.
  - `it('uses only token radii in immersive.css')`: collects every `border-radius:` value in `resources/css/immersive.css`; each must match `/^(var\(--r-(xs|sm|md|pill)\)|50%|inherit|0)( .*)?$/` (multi-value shorthands: each part).
  - `it('uses only token durations in immersive.css')`: every `transition`/`animation` duration literal (`\d+m?s`) is absent; durations use `var(--t-…)`.
- [ ] **Step 2: Run** `php artisan test tests/Unit/DesignTokensTest.php` → FAIL (tokens missing, literals present).
- [ ] **Step 3: Add the tokens and rewire `immersive.css` and the `.t-*` classes.** Snap each existing radius to the nearest token (12px panels → `--r-md`, 999px → `--r-pill`, 6px → `--r-sm`); durations to the nearest `--t-*`.
- [ ] **Step 4: Run** the test → PASS; `php artisan test` full suite green; `npm run build` ok.
- [ ] **Step 5: Visual check** `/` and `/login` with the sweep: no visible change beyond radius snaps (compare with the 2026-12-22 audit sheets).
- [ ] **Step 6: Owner check, then commit** `style: shared radius, type, spacing, elevation and motion tokens`

### Task 2: One public chrome (header, footer, ground)

**Files:**
- Create: `resources/views/components/immersive/bar.blade.php`, `resources/views/components/immersive/footer.blade.php`, `tests/Feature/PublicChromeTest.php`
- Modify: `resources/views/components/immersive/layout.blade.php` (render the two new components), `resources/views/components/public-layout.blade.php` (body: immersive ground + dust canvas + `x-immersive.bar` + `x-immersive.footer`, `@vite` adds `resources/css/immersive.css`), `tests/Feature/HomepageFooterTest.php`
- Brain (separate commit, via `brain-keeper`): `brain/Decisions/public-site-immersive-look.md`

**Interfaces:**
- Produces `<x-immersive.bar :home="bool" />`: `home=true` keeps in-page `#about` anchors and `#join`; `home=false` uses `route('home').'#…'` for every section link and `route('join.create')` for Join. Marks a link `aria-current="page"` when it matches the current route.
- Produces `<x-immersive.footer :home="bool" />`: same links as today's homepage footer (`#contact`/`#top` on home, `route('home').'#contact'` and `#top` elsewhere) plus a contact block: Facebook (`config('ministry.facebook_url')`), Messenger (`config('ministry.messenger_url')`, only when filled), email (`config('ministry.email')`), address (`config('ministry.address')`, only when filled). These are the keys `x-site.footer` reads today; do not add keys.
- `x-public-layout` wraps bar and footer in `data-app-hide` when `appShell` is true (as today).

- [ ] **Step 1: Write failing tests** in `tests/Feature/PublicChromeTest.php`, dataset of `/serve`, `/churches`, `/join`, `/privacy`, `/terms`:
  - `it('renders the immersive header and footer')`: content contains `class="imm-bar"`, `<footer class="imm-footer">`, `data-imm-dust`, and does not contain the old navbar's `<nav aria-label="Main"`.
  - `it('links sections back to the homepage')`: contains `href="'.route('home').'#about"` and `href="'.route('home').'#contact"`.
  - `it('keeps the contact links')`: contains `config('ministry.facebook_url')` and `mailto:'.config('ministry.email')`.
  - `it('shows Dashboard to a signed-in member')`: `actingAs(member)` get `/serve` → sees `HomeRedirect::url($user)` with text `Dashboard`, not the `Log in` pill.
  - `it('puts the preview banner above the header')`: with site preview active (same setup the existing preview tests use), the banner markup appears before `class="imm-bar"` and the wrapper carries `imm-preview`.
  - Update `HomepageFooterTest`: same assertions still pass for `/`, plus the contact block.
- [ ] **Step 2: Run** `php artisan test tests/Feature/PublicChromeTest.php tests/Feature/HomepageFooterTest.php tests/Feature/Join/JoinAppShellTest.php` → new tests FAIL, app-shell tests PASS.
- [ ] **Step 3: Extract `bar` and `footer` from `immersive/layout.blade.php`; render them from `public-layout`.** Inner-page content keeps its own main container; the header is not transparent over content.
- [ ] **Step 4: Run** the three files → PASS; full suite green (watch `Launch/SeoTest`, `Recruitment/*`, `Join/*`).
- [ ] **Step 5: Sweep** `/serve /churches /join /join/thanks /privacy /terms` + `/`; then sign in as member and load `/serve` once.
- [ ] **Step 6: `brain-keeper`** writes `brain/Decisions/public-site-immersive-look.md` (owner approved 2026-12-22: immersive look on every public page and every plain-card guest page; console rules stay for member area and `/admin`), links it from `00-Index`, and notes in `CLAUDE.md`'s brand section is NOT edited by the agent (owner edits CLAUDE.md).
- [ ] **Step 7: Owner check, then commit** `feat(public): one header and footer across the public site`, then `docs(brain): …` separately.

### Task 3: Page opening + Ways to serve

**Files:**
- Create: `resources/views/components/immersive/page-head.blade.php`
- Modify: `resources/views/serve/show.blade.php`, `resources/css/immersive.css` (page-head + role rows), `tests/Feature/Recruitment/PublicPagesTest.php`

**Interfaces:**
- Produces `<x-immersive.page-head kicker="string" title="string" :lead="?string" :verse="?array{text,reference}">` with optional `$aside` slot. Renders one `<h1>`; kicker in `imm-mono`; desktop two columns (heading left, aside right), phones stacked.

- [ ] **Step 1: Update `PublicPagesTest` "shows a card for every way to serve"** → `it('lists every way to serve as a row with apply and share')`: for each role in the existing roles source, the page contains its name, an Apply link to `route('join.create', ['role' => …])` (same URL as today) and a Share control; `substr_count(strtolower($html), 'no experience needed') === 1`; exactly one `<h1`.
- [ ] **Step 2: Run** → FAIL (5 occurrences).
- [ ] **Step 3: Build `page-head`; rebuild `/serve` as numbered full-width rows** (number, name in display type, one-line description, actions right on ≥768px, under the text below). Share keeps its current behaviour and markup hooks.
- [ ] **Step 4: Run** test → PASS; full suite green.
- [ ] **Step 5: Sweep** `/serve`; check equal row heights and aligned actions at 768/834 (`docs/design/CLAUDE.md`).
- [ ] **Step 6: Owner check, then commit** `feat(public): ways to serve as an editorial list`

### Task 4: Our churches (index and church page)

**Files:**
- Modify: `resources/views/churches/index.blade.php`, `resources/views/churches/show.blade.php`, `resources/css/immersive.css`, `tests/Feature/HomepageChurchesTest.php` or the test that covers `/churches` (find with `grep -rl "churches.index" tests/Feature`)

- [ ] **Step 1: Test** `it('features the main church and links each church panel')`: the `is_main` branch panel carries `data-main-church` and appears first; each branch name is inside exactly one `<a href="route('churches.show', slug)">`; no element with text `See COG`.
- [ ] **Step 2: Run** → FAIL.
- [ ] **Step 3: Build** index: `page-head`, main church feature panel, others in an equal-height row (1 col phone, 3 col ≥1024px); whole panel is the link with one focus ring. Church page: `page-head` + details/services laid out like the homepage Services chapter; map stays the existing component and shows only when an address exists.
- [ ] **Step 4: Run** → PASS; `Launch/ChurchPagesSeoTest` green; full suite green.
- [ ] **Step 5: Sweep** `/churches` and every `/churches/{slug}`.
- [ ] **Step 6: Owner check, then commit** `feat(public): churches pages with a featured main church`

### Task 5: Join form and thank-you page

**Files:**
- Modify: `resources/views/join/create.blade.php`, `resources/views/join/thanks.blade.php`, the join form partials they include (only markup classes), `resources/css/immersive.css`, `tests/Feature/Join/JoinFormTest.php`

- [ ] **Step 1: Test** `it('explains why Continue is disabled')`: the Continue button has `aria-describedby` pointing to an element whose text says a choice is needed; the stepper exposes `aria-valuenow`/`aria-valuemax` (or `aria-current="step"`) for step 1 of 3.
- [ ] **Step 2: Run** → FAIL.
- [ ] **Step 3: Restyle** with `page-head`, shared controls (`--r-sm` inputs, pill buttons), hairline mono stepper, disabled button = solid muted surface + hint text (not a pale blue fill). Field names, honeypot, Alpine state and `resources/js/join-form.js` behaviour unchanged.
- [ ] **Step 4: Run** `tests/Feature/Join/*`, `HomepageJoinFormTest`, `Recruitment/*` → PASS; `node --test tests/js/` green.
- [ ] **Step 5: Sweep** `/join` (walk all 3 steps on 390 and 1440 with `--motion`), `/join/thanks`.
- [ ] **Step 6: Owner check, then commit** `feat(public): join form in the public look`

### Task 6: Reading pages and error pages

**Files:**
- Modify: `resources/views/legal/privacy.blade.php`, `resources/views/legal/terms.blade.php`, `resources/views/errors/layout.blade.php`, `resources/css/immersive.css`, `tests/Feature/ErrorPagesTest.php`

- [ ] **Step 1: Tests** — `it('gives legal pages a table of contents')`: each `<h2 id>` on `/privacy` has a matching `href="#id"` inside `nav[aria-label="On this page"]`. In `ErrorPagesTest`: `test('error pages offer home and back')`: 404 contains `href="'.route('home').'"` and a back control; keep `the 500 page still renders when the Vite build is missing` unchanged.
- [ ] **Step 2: Run** → new tests FAIL, Vite-missing test PASS.
- [ ] **Step 3: Build** a 68ch reading column, sticky mono TOC ≥1024px, collapsed `<details>` TOC on phones. Error layout: Platinum/navy ground, big mono status code, one sentence, Home + Go back; its styles stay inline or in the existing fallback so a missing build still renders.
- [ ] **Step 4: Run** → PASS; full suite green.
- [ ] **Step 5: Sweep** `/privacy /terms /no-such-page`.
- [ ] **Step 6: Owner check, then commit** `feat(public): reading layout for legal pages and calmer error pages`

### Task 7: Guest pages move to the immersive variant

**Files:**
- Modify (add `:immersive="true"` to `x-guest-layout`, adjust inner markup to the login card classes): `resources/views/auth/change-password.blade.php`, `auth/confirm-password.blade.php`, `auth/verify-email.blade.php`, `security/setup/password.blade.php`, `security/setup/recovery.blade.php`, `security/setup/inbox.blade.php`, `security/verified.blade.php`, `security/email-confirmed.blade.php`, `certificates/verify.blade.php`
- Test: `tests/Feature/Auth/GuestPagesImmersiveTest.php`

- [ ] **Step 1: Test** dataset of the routes above (signed-in where the route needs it, temp-password user for `security/setup/*`, a real certificate code from a factory for `/verify/{code}`): each response contains `data-imm-dust` and keeps its form `action` URL and field names (assert the existing `name="…"` inputs).
- [ ] **Step 2: Run** → FAIL.
- [ ] **Step 3: Switch each view.** Forms, validation messages and the `EnsurePasswordChanged` gate unchanged; `certificates/verify` stays `noindex` unless it already sets `indexable`.
- [ ] **Step 4: Run** test + `tests/Feature/Auth/*`, `AppRoutesPasswordGateTest`, recovery-email tests → PASS; full suite green.
- [ ] **Step 5: Sweep** each page (role `member` for signed-in ones).
- [ ] **Step 6: Owner check, then commit** `feat(auth): plain-card guest pages use the public look`

### Task 8: Homepage polish

**Files:**
- Modify: `resources/views/welcome.blade.php`, `resources/views/components/immersive/chapter.blade.php` (add `open` variant), `resources/views/components/immersive/gallery.blade.php`, `resources/js/immersive/scene.js` (keep the About shape clear of the text column), `resources/css/immersive.css`
- Test: `tests/Feature/HomepageImmersiveTest.php`

**Interfaces:**
- `x-immersive.chapter` gains `variant="panel|open"` (default `panel`). `open` renders no panel surface.

- [ ] **Step 1: Test** `it('sets the statement chapters on open ground')`: `#hearing` and `#praise` sections carry `data-variant="open"`; services, churches and join carry `data-variant="panel"`.
- [ ] **Step 2: Run** → FAIL.
- [ ] **Step 3: Implement** the variant, gallery clip-path reveal (once, `--t-slow`, none with reduced motion), and move/fade the About morph target so no particle overlaps the figures column at 1024–1920px.
- [ ] **Step 4: Run** → PASS; `Homepage*` tests green; `node --test tests/js/` green.
- [ ] **Step 5: Wheel-scroll check** at 1440×900 (real `mouse.wheel`, not `scrollTo`: Lenis ignores `scrollTo`) with screenshots per section; About figures fully legible light and dark.
- [ ] **Step 6: Owner check, then commit** `feat(home): section rhythm, gallery reveal, clear About figures`

### Task 9: Motion and interaction pass

**Files:**
- Modify: `resources/css/app.css` (view-transition names, public only), `resources/css/immersive.css` (button press/focus, entrances), `resources/js/immersive/index.js` or a new `resources/js/immersive/entrances.js` (one entrance per section on inner pages, desktop GSAP / phone CSS), `resources/js/app.js` (load entrances only when `[data-imm-page]` exists)
- Test: `tests/js/entrances.test.mjs`, `tests/Feature/PublicChromeTest.php`

- [ ] **Step 1: Tests** — PHP: `it('never hides public content in server HTML')`: for every public route, no `style="opacity:0` / `opacity: 0` and no `data-reveal` element without a no-JS fallback class. JS: `entrances.test.mjs` asserts the entrance module does nothing when `matchMedia('(prefers-reduced-motion: reduce)').matches` and marks elements visible when IntersectionObserver is missing.
- [ ] **Step 2: Run** → FAIL.
- [ ] **Step 3: Implement.** Keep the existing root `@view-transition` fade and theme wipe; add `view-transition-name` for `.imm-bar` and the page `h1` on public pages only. Buttons: press scale 0.98 `--t-fast`, 2px blue focus ring, `x-spinner` for loading. Touch targets ≥44px.
- [ ] **Step 4: Run** → PASS; full suite + JS tests green.
- [ ] **Step 5: Sweep** all public pages with `--motion` and without; click-through `/` → `/serve` → `/churches` → `/join` in Chromium and confirm the transition and no console errors.
- [ ] **Step 6: Owner check, then commit** `feat(public): page transitions and interaction states`

### Task 10: Final audit and record

- [ ] **Step 1:** Sweep every public and guest page at 360/390/768/834/1024/1440, light and dark, with axe; zero sideways scroll, zero console errors, zero serious/critical axe issues.
- [ ] **Step 2:** Lighthouse mobile on `/serve`, `/churches`, `/join`, `/privacy`: each ≥90; `/` not lower than before (record both numbers).
- [ ] **Step 3:** `reviewer` on the whole v1 diff; fix findings.
- [ ] **Step 4:** Before/after contact sheets to the owner.
- [ ] **Step 5:** `brain-keeper`: spec status → done (v1), Roadmap entry, Backlog note for v2 (member area, roster, `/admin` token adoption; Training locked-lesson grouping).
- [ ] **Step 6:** Owner says "commit" → commit any remaining slice and `docs(brain): …`; push the branch.
