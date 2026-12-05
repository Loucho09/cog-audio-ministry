# Hero master fix

> Superseded in part 2026-11-29 by [[hero-css-console]] (3D desk off, CSS console, chapters as SCENEs, desktop only).

Status: superseded / done via later hero work ([[hero-css-console]], [[hero-controllable-console]], [[homepage-full-improvement]]), merged to main via homepage-hero-redesign; checkboxes never ticked, leftover items tracked in Backlog if any (see [[hero-master-fix-tasks]])
Phase: 1 homepage redesign follow-up
Goal: fix hero bugs, fit the hero to 100svh at every breakpoint, and apply a light/dark palette across the whole site including the hero.
Users: visitor
Screens / routes: `/` (hero, marquee, About, all sections, footer), public navbar and mobile menu, theme toggle.
Data changes: none.
Permissions: public.
Out of scope: new features, live-text wordmark, section redesigns beyond theming.
Tasks: [[hero-master-fix-tasks]]
Notes / decisions: [[dark-palette-navy]], [[homepage-console-brand]], [[hero-join-brand-exception]], [[3d-on-tablets-and-phones]], [[dark-mode-css-variable-tokens]]

Supersedes/absorbs: mobile-pass slice 3 (mobile 3D + chapters) in [[mobile-pass-tasks]], and the skipped eye-comfort light/dark feature ([[dark-mode]]).

Owner decisions 2026-11-29:
- Dark palette switches to navy #0B1120 ([[dark-palette-navy]]).
- Wordmark KEEPS the official logo image (`logo-full`). Fix the black box without switching to live text. Light mode darkens it via CSS.
- Run all slices, report at the end.

## A. Bugs
1. Black box behind the wordmark on load: transparent every frame.
2. Hero text visible by default (opacity 1 in CSS). Intro `gsap.from` autoAlpha runs after `document.fonts.ready`, 1.2s max.
3. Remove inline "LOADING SURFACE 0xx%" text. Loader is a small absolute overlay inside the desk box. Poster and live 3D use the same camera framing (pure crossfade). Hero CLS 0.
4. Join scramble: only on real hover, under `(hover:hover)` and `(pointer:fine)`; ignored while scrolling; kill any running scramble first; resolves to readable text within 400ms. Touch: no scramble, no magnet; tap = press + wave burst + "LET'S GO".
5. Running border light sits exactly on the rounded border (SVG sized via ResizeObserver, stroke inside bounds). Fader underline only on the Join button: removed from "See service times", none on tap.
6. Hero pins and plays 5 chapters on every size (desktop ~400vh, tablet ~300vh, phone ~200vh). Crossfade pre-rendered chapter frames where live 3D is not running. `ScrollTrigger.refresh` on resize/rotate, `ignoreMobileResize: true`.
7. Soft 120-160px fade from the marquee into About, no flashbang in either theme.

## B. Layout (hero = 100svh always)
- Phone <=767: rows header 56 | text auto | desk flex1 (min 34svh) | chevron 40. Wordmark `clamp(52px,17vw,76px)`. Eyebrow, wordmark, MINISTRY, tagline, tooltip pill, buttons (full width, stacked, 48px tall, 10px gap). Psalm quote hidden on phone (moved to About). Desk fully visible, centered, contact shadow. Height <700px: tagline hidden, wordmark -10%, buttons side by side.
- Tablet portrait 768-1023: wordmark `clamp(64px,11vw,96px)`, Psalm visible, buttons side by side at auto width, desk min 40svh, text max 560px, 32px side padding.
- 1024-1279: two columns, text left max 460px, desk right/lower-right at 3/4 angle, wordmark `clamp(72px,8vw,110px)`.
- >=1280: current desktop layout, container 1280.
- All: 48px clear above the chevron, chevron never overlaps desk or buttons, no horizontal overflow.

## C. Theme
- CSS vars, Tailwind `darkMode: class`, default system, localStorage toggle, inline head script (no flash). Theme change ~400ms with 3D lights tweening.
- Light: bg #F8FAFC, cards #FFFFFF, border #E2E8F0, headings #0F172A, body #334155, muted #64748B, accent #0284C7, buttons #0369A1.
- Dark: bg #0B1120, cards #111827, borders #1E293B, headings #E2E8F0, body #CBD5E1, muted #94A3B8, accent #38BDF8, buttons #0369A1.
- Hero light: studio bg #EEF2F7, grid #E2E8F0, red/blue streaks ~15% opacity, bright-room desk lighting (desk stays black, soft shadow, little bloom), MINISTRY #334155, tooltip white pill with #E2E8F0 border, #0F172A text, sky dot; outline button #CBD5E1 border, #0F172A text.
- Hero dark: current look, streaks ~40% of current, deep red #7F1D1D (not magenta), not behind the wordmark; bloom only on LEDs/screens, low; headline #E2E8F0.
- All sections, gallery, schedule, next-service card, footer, mobile menu, focus rings, tooltips follow the theme. WCAG AA. Dark body weight 400. Photos `brightness(.9)` in dark.

## D. Verification checklist
- Screenshots at 390/430/768/820/1024/1440, light and dark: load, scroll through hero, back up, hover/tap Join, toggle theme.
- Lighthouse mobile: Perf >=75, A11y >=95, CLS 0.
- `npm run build`, `php artisan test`, `./vendor/bin/pint` pass.
