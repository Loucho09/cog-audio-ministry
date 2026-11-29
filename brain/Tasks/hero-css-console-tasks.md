# Hero CSS console tasks
Spec: [[hero-css-console]]

- [x] 1. Fonts: Allison + Montserrat 800 (Bunny link in public layout only, Tailwind `font-script` / `font-logo`), decision note, TypographyTest update.
  - Done 2026-11-29. Decision: [[hero-wordmark-fonts]].
- [x] 2. Hero text block: text wordmark on all sizes (drop logo-full image + its preload from the hero), verse on all sizes, next-service line (pass schedule into hero), volunteers pill above CTAs. Tests.
  - Done 2026-11-29. Next service from `ServiceSchedule::nextOccurrence()`.
  - Difference: the "We serve our church through sound…" paragraph moved from the hero to About.
- [x] 3. CSS console partial (`home/partials/hero-console.blade.php`) + CSS (theme tokens, tilt, scrim) + `hero-console.js` driver (meters, faders, off-screen pause, reduced motion).
  - Done 2026-11-29. Story labels are SCENE 01 to 04 (see [[hero-css-console]]).
- [x] 4. Wire below 1024: hide poster/frames/canvas, hero.js skips 3D under 1024, phone/tablet layout, no chapters pin under 1024. Update hero tests.
  - Done 2026-11-29.
  - Difference: 3D is off on every size (`DESK_3D = false`), not only below 1024.
- [x] 5. Desktop fallback = CSS console wide layout (replaces poster when 3D cannot run); screenshots 375/390/414/430/768/1024/1440 both themes; reviewer; Lighthouse; brain update.
  - Done 2026-11-29.
  - Difference: the desktop fallback became "CSS console everywhere, 3D off" (no poster).
  - Checks: tests 1029 (1028 pass, 1 skipped), Pint ok, build ok, Lighthouse A11y/BP/SEO 100. Mobile perf 79, still under 90 (see [[Backlog]]).
