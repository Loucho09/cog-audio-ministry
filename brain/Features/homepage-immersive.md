# Homepage immersive 3D
Palette superseded 2026-12-09 by [[clean-platinum-theme]] (cream/gold colours below are no longer used).
Status: built, uncommitted, awaiting owner check (2026-12-08; on `main`)
Phase: 7 (post-launch design change)
Goal: Replace the console homepage with the owner-approved immersive 3D design (`docs/design/homepage-immersive/3d.html`), fed by the same real data, without changing any other page.
Users: visitor (guests and admins in "View site" preview; signed-in users are still redirected from `/`)
Screens / routes: `/` only (`HomeController` unchanged). New homepage-only layout `x-immersive.layout`.
Data changes (tables, columns): none. Config only: `ministry.vision`, `ministry.mission` default to the owner's words; new `ministry.hero_verse` (Psalm 150:6) and `ministry.scripture` (John 1:1, Romans 10:17). `ministry.verse` (Psalm 66:8) is reused for the "His praise" chapter.
Permissions: none new. Public page.
Out of scope: restyling the join form modal (kept as-is), the `/join` page, other public pages, deleting the old `x-home.*` components and `resources/js/home` (kept on disk, unused).
Tasks: slices below
Notes / decisions: [[homepage-immersive-3d]]. Mobile header follow-up (below 768px Login/Dashboard pill, 2026-12-09): [[mobile-header-login]]

## Design note
- Screens: one long page of 13 chapters over a fixed three.js canvas: Mixer (hero), Church of God, About, Churches, Services, Hearing, What we do, Notices (only when there are public notices), Gallery, Team (only when `show_team` is on), His praise, Join, Contact, then the footer. Churches and Services sit right after About (owner, 2026-12-26: people search for our location and service times).
- Phone 360px: one column, text low on the screen with the scene above it; header shows logo, theme, Join (Log in also in the footer); no rail; fewer particles.
- Tablet 768px: one column, wider panels; two-column grids inside panels (services, churches, gallery).
- PC 1280px: header nav links, chapter rail on the right, panels left/right/centre with the scene pushed to the other side.
- States: next service (server first paint, refreshed each minute by `next-service.js`), empty services ("Service times will be posted soon."), no notices (chapter hidden), no gallery photos ("Photos coming soon" + pending tiles), team placeholders, contact "to be added" notes, address map only when set.
- Fallbacks: reduced motion (no time animation, still scene, no marquee or counters); no WebGL (canvas removed, plain background, all panels visible); no JS (all panels visible, values server-rendered).
- Accessibility: one h1 (hero wordmark with screen-reader text), skip link, visible gold focus ring, 44px tap targets, `aria-hidden` canvas/marquee, live service text in an `aria-live` region.

## Slices
1. Brain: decision + spec + CLAUDE.md pointer; config vision/mission/verses. (done)
2. Layout + header + footer + CSS (`components/immersive/layout`, `resources/css/immersive.css`, vite input). (done)
3. Chapters as Blade components (`components/immersive/*`) with real data; `welcome.blade.php` switched. (done)
4. JS: UI layer (`resources/js/immersive/index.js`) and three.js scene (`resources/js/immersive/scene.js`), loaded from `app.js` only when `[data-immersive]` exists. (done)
5. Tests: new `HomepageImmersiveTest`; old console-markup tests updated or retired. (done)

## 2026-12-08 reference sync
Status: built, uncommitted, awaiting owner check. Ported the owner-approved reference `docs/design/homepage-immersive/3d.html` into the Laravel homepage. Decision: [[homepage-immersive-3d]].

- Hero: no "3D design preview · not live" tag. Layout: copy on top (next service line, COG Audio wordmark, tagline, Psalm 150:6), cross in the middle, buttons at the bottom. Under 768px the "16 CH · Live mix" and "Scene 01" readout pills are hidden and the buttons stack full width (Join the team, then Service times: radius 8px, min-height 52px).
- Join the team button (`.imm-jbtn`): conic-gradient twin comets running light (4s lap, 1.3s on hover/focus), OPEN segment with pulse, label roll "Join the team" to "Apply now" (aria-hidden), arrow slide, gold fill on hover/focus, focus ring, dark-only halo, full width under 640px. Opens the existing join form via the `join:open` event; `href` `/join` as fallback. No CLOSED state, no config flag.
- Scene (`resources/js/immersive/scene.js`): no cursor push (md = 0; camera parallax stays).
  - Cross: CROSS_Y 3.3, CROSS_S .85, dense cloud (8% core, 58% vertical, rest crossbar).
  - Per-device cross scale uniform `uCS`: phone (<768) 2.1 * .85, tablet (768-1179) 1.6 * 1.05, desktop (>=1180) 1.7.
  - Hero vertical beam: 0.9 x 16 plane at (0, CROSS_Y, -6.7), opacity heroOn * dark .65 / light .5.
  - EQ spectrum: 64 bars across x -7..7 at the crossbar, opacity heroOn * dark .3 / light .24, targets every 40ms. Reduced motion = still bars.
  - heroOn = max(0, 1 - uS * 1.6).
- Theme switch (homepage only): native View Transitions. A soft circle grows from the cross (hero on screen, scrollY < 0.5 viewport) or from the toggle (scrolled). 500ms, blur 6px to 0. `html.vt` disables CSS transitions during it (no blink). Theme snaps in the scene. Clicks are ignored while it runs. Fallback (reduced motion or no View Transitions): 0.4s crossfade (`tfade`). Other pages keep the normal toggle. Hook: `data-imm-theme-switch` on the toggle; `initThemeSwitch` in `resources/js/immersive/index.js`.
- 2026-12-08 Blink fix:
  - Cause 1 (end-of-reveal blink): the WAAPI animation on `::view-transition-new(root)` had no fill, so when the 500ms animation ended the mask radius (`--tr`) snapped back to 0 for a frame and the old theme flashed before the View Transition was torn down. Fix: `fill: 'forwards'` (`resources/js/immersive/index.js`).
  - Cause 2 (stale 3D frame): the scene now calls `renderer.render(scene, camera)` synchronously at the end of `applyTheme` (`resources/js/immersive/scene.js`), so the new view's canvas already shows the new theme. `uLight` snaps (no tween) inside the transition.
  - Already in place and unchanged: `html.vt` added before `startViewTransition` (all CSS transitions off inside it, removed when finished); browser default cross-fade off (`animation: none`, `mix-blend-mode: normal`, new view `z-index: 2`); mask `radial-gradient(#000 calc(var(--tr) - 90px), transparent calc(var(--tr) + 60px))`; `--tr` 0 to farthest corner + 100px with blur 6px to 0; 500ms `cubic-bezier(.3,.6,.2,1)`; origin = cross when scrollY < half the viewport, else the toggle; clicks ignored until finished; 0.4s `tfade` crossfade fallback with reduced motion or no View Transitions; only one theme switch per click (the homepage listener stops the shared site toggle's own click handler). No flash overlay or section cascade.
  - Verified 2026-12-08: 120 switches (10 each way at 375, 768 and 1440 CSS px, at the top and scrolled). The radius only grew, it always reached the far corner, the right theme every time, 0 console errors. `/login` and `/join` toggle normally.
  - Embedded browsers (2026-12-08): the owner saw "Render process gone: crashed" in VS Code's built-in browser (Electron) when clicking the toggle repeatedly; it could not be reproduced in Chrome 158 (320 rapid clicks, real Intel GPU). Fix: when the user agent contains "Electron/", the homepage uses the 0.4s `tfade` crossfade instead of the View Transition reveal (`resources/js/immersive/index.js`). Real browsers keep the reveal. Test the reveal in Chrome or Edge, not inside VS Code.
- Roomy cards: sections fit their content (padding 45px; 22px 14px on phones). Cards max 1120px. Glass panel 50% (light `rgba(250,248,243,.5)`, dark `rgba(6,9,18,.5)`), blur 1.1px, text guard (text-shadow halo in the page colour), stronger inner boxes, muted text inside cards.
- Columns: About, Hearing, His praise, Join use 1.15fr / 1fr. What we do: replaced 2026-12-31, see [[what-we-do-lines]] (was 5 boxes). Services: next-service card and weekly boxes 1fr / 2fr. Churches: 4 across (2 under 1024px). Gallery: 2fr 1fr 1fr, first photo 2 rows tall.
- Fixed: `backdrop-filter` was dropped by the CSS minifier (only `-webkit-` survived), so glass blur did not work in Chrome. Declaration order swapped.
- Intentional differences from the reference:
  - Real data instead of sample text: next service line without the service name (as before), 5 weekly service lines so one box wraps, real notices count, Team behind its flag, real roles and chips, Facebook links.
  - Hero next-service line keeps its 44px tap target (about 6px lower).
  - Small gold text keeps the accessible `--im-gold-text` tone.
