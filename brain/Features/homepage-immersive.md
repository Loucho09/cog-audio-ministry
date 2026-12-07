# Homepage immersive (3D light)
Status: in progress (started 2026-12-07, branch `feature/app-redesign-v14-yvr81b`)
Phase: 7 follow-up (homepage rework, owner request; design approved by leadership 2026-12-07)

Goal: replace the console-hero homepage with the approved "Let there be sound" design: one fixed three.js cloud of light behind the whole page that morphs into a shape per chapter (light mixer + cross in the hero, Church of God logo, the Word, sound strands, five rings, seven days, three cards, four beacons, frame tunnel, circle of people, cross, open sky, horizon). Text sits on glass panels beside the shape.

Design source (approved as is): `docs/design/homepage-immersive/3d.html` (shared link: https://claude.ai/artifact/43y81aouS7zEaSbzeZnekF).
Brand exception: [[homepage-immersive-brand]].

Users: visitor (and members/admins on `/` when signed out).

Screens / routes: `/` only. Navbar, footer and every other page stay as they are; only the homepage gets the new palette.

Chapters (in order): Hero (mixer + cross, Psalm 150:6) · marquee · Church of God logo · 01 About (John 1:1, live counts, vision/mission) · 02 Faith comes from hearing (Romans 10:17) · 03 What we do (five roles) · 04 Services (real schedule, next/live) · 05 Notices (real announcements, hidden when none) · 06 Churches (real branches) · 07 Gallery (real photos + lightbox) · 08 Team (behind `show_team`) · 09 Why we do it (Psalm 66:8) · 10 Join (real 3-step form) · 11 Contact (config contacts, map when address set).

Data changes: none. All sections keep their current data (HomeController unchanged).

Behaviour kept: live/next service line, join form (lazy Alpine, `#join`, `?role`), gallery lightbox, notices, map only with an address, Messenger only when set, team flag.

Motion / 3D: `resources/js/home/light-scene.js`, loaded only on `/` with the current capability gate. Reduced motion or no WebGL: no canvas, panels visible, page fully usable. Phones get fewer particles and a lower pixel ratio.

Removed from the homepage: the controllable console hero (`x-hero.console`, `resources/js/console/*`, kept on disk, not loaded on `/`).

Permissions: none (public page).

Out of scope: other public pages, admin, app pages, new content beyond the approved design text.

Slices:
1. [x] Spec, brand decision, CLAUDE.md rules (this note). 2026-12-07.
2. [x] Stage: palette scoped to `/` (`html:has([data-immersive])` in app.css), fixed canvas + `light-scene.js`, chapter rail, hero per design, new chapters `home/cog`, `home/hearing`, `home/praise`, John 1:1 in About, hero verse Psalm 150:6, vision/mission defaults. 2026-12-07.
   Built the cheap way: every existing section is wrapped in a chapter (`.imm-ch`) and its container becomes the glass panel through CSS, so data, the join form, the gallery viewer and their tests are unchanged. Glass blur sits on `::before` and the reveal is opacity only, so `position: fixed` overlays inside panels still work.
3. [ ] Owner check on the desktop: `php artisan test`, `./vendor/bin/pint`, then `/` at 360/768/1440 in both themes (navbar over the hero, services, gallery viewer, join sheet, contact map). Fix what looks off per section.
4. [ ] Clean-up: remove the dead homepage motion files once the owner is happy (see Backlog).

Checked in the cloud (static harness, Chromium + SwiftShader): scene renders in dark and light, hero mixer + cross, praise cross + beam, phone 390px, no console errors, no sideways scroll. The real Blade page was NOT rendered there (no PHP 8.4).
Tests changed: hero tests rewritten (`HomepageSectionsTest`, `HomepageHeroStoryTest`); `HomepageHeroConsoleTest` and `Homepage3dDevFlagTest` removed (the console hero and its dev flag are gone from `/`).
Owner note: a local `.env` that still sets `MINISTRY_VERSE_TEXT`/`MINISTRY_VERSE_REFERENCE` to Psalm 66:8 overrides the new hero verse; remove those lines or set Psalm 150:6. Also remove empty `MINISTRY_VISION=` / `MINISTRY_MISSION=` lines, or the About cards show "Coming soon".

Notes: tests can't run in the cloud session (PHP 8.3 there, Pest 5 needs 8.4); owner runs `php artisan test` and `./vendor/bin/pint` on the desktop after each push.
