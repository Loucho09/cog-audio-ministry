# Mobile perf (lazy Alpine roots and console first fit)
Status: committed, not merged. Commits dd3c5a3 (flaky icon test fix) and 995f066 (perf) on `feature/mobile-perf`, stacked on `feature/mobile-pass` (c8ff576, 92ac90d, 82b6758) on `qa/full-check`. NOT merged or pushed; owner merges. Owner phone check pending.
Phase: 7
Goal: cut the mobile homepage main-thread work (Lighthouse mobile Performance toward 90+) without changing how the page looks or works. Also fix WCAG 2.5.8 target size on the console keys.
Users: visitor (phones first)
Screens / routes: `/` (homepage join form scope, gallery lightbox, hero console first fit), `/join` (join form, eager after a failed no-JS submit).
Data changes: none.
Permissions: public.
Out of scope: hero entrance glitch on phones (Backlog), content-visibility on below-fold sections, hiding the console shell until ready, desktop perf tuning, new packages.

## What changed
- `resources/js/alpine-lazy.js`: the homepage join form scope and the gallery lightbox start with `x-ignore`, so Alpine does not boot them on load. They wake when:
  - the section is near the viewport (IntersectionObserver), or
  - the visitor touches, focuses or clicks inside them, or
  - the URL has `#join` or a `?role` param.
  - `fbclid` and `utm_*` tracking params do not wake them (they stay lazy).
  - A `join:open` event is re-dispatched after wake, so the Apply button still opens the sheet on the first tap.
- Join form is eager after a failed no-JS submit, so server errors show with their fields.
- Console first fit runs in short tasks (try/finally, stale-run cancel). A 600ms safety timer runs a sync fit if the task split stalls.
- MUTE and SOLO keys: 9px gap with split hit areas (WCAG 2.5.8). Faders about 6px shorter.

## Results (local, `php artisan serve`, Lighthouse mobile)
- A11y 100 (was 97).
- Perf median about 84 while the machine was steady (was about 78-81). Local runs are noisy (68-97). TBT is dominated by headless GPU-process wait, not page JS. Final runs were unusable because of machine load.
- Desktop Lighthouse not re-measured reliably.
- Playwright at 1280 and 390: no console errors, join opens once, deep link works, `fbclid` stays lazy.
- Real number must come from the production host (LAUNCH-DAY step 12, PageSpeed Insights).

## Checks
- Reviewer: no blockers. 2 must-fix and 4 should-fix, all applied and verified.
- Suite: 2150 tests, 2148 pass, 2 skip, 0 fail (parallel). Pint clean. Build ok.

## Next if production is below 90
See [[Backlog]] (section "Parked from mobile-perf"): hide console shell until ready, content-visibility on below-fold sections on phones.

Notes / decisions: [[lazy-alpine-roots]], [[mobile-pass]], [[mobile-pass-judgment-calls]], [[hero-controllable-console]]
Tasks: none (commit-level work; follow-ups in [[Backlog]])
