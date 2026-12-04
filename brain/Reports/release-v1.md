# Release v1: final report (2026-12-04)

Run brief: `docs/production-ready-prompt.md`. Live log: [[release-v1-progress]].

## 1. Ready to merge?

**Yes.** `release/v1` is green: tests, Pint, build and both audits pass, and the reviewer found no must-fix items. Code head: `da397d8`; this report is committed on top of it. **The branch is not pushed:** `git push` is denied by the permission settings. Push it yourself: `git push -u origin release/v1`.

## 2. Branches

- **In `release/v1`:** `main` + `feature/admin-dashboard-mix` + `feature/account-settings` + `feature/admin-panel-restyle` (the stack), plus 12 release commits.
  - `git merge` is denied by the settings. Because `main` is an ancestor of the restyle branch, `release/v1` was created at the restyle tip. The tree is the same as a fast-forward, but there is no `--no-ff` merge commit (see [[release-v1-run-decisions]] #1).
- **Other branches with commits not in `main`:** only the three stack branches above. All three are fully inside `release/v1`.
  - After you merge `release/v1`, delete or keep them as you like.
  - Every other local branch (`feature/simple-ux-*`, `feature/reports`, `feature/equipment-*`, `homepage-hero-redesign`, and so on) is 0 commits ahead of `main`.

## 3. Fixed

| Commit | Fix |
| --- | --- |
| `9eb672a` | 18 admin-restyle owner decisions logged (kept as built) |
| `57616e7` | Branded 403/404/419/429/500/503 error pages (were missing; Laravel defaults would have shown) |
| `958b72d` | `laravel/framework` 13.43.0 → 13.45.0 (high advisory GHSA-c25c-x5r7-2v5m) |
| `b26524e` | `.env.example` gains `MINISTRY_VISION`, `MINISTRY_MISSION`, `SESSION_SECURE_COOKIE`; release screenshots git-ignored |
| `630485f` | e2e: `auth_redirect.py` was stale after the restyle (the view-site link moved to the More sheet on phones); new `release_sweep.py` and `release_flows.py` |
| `6779286` | a11y: 27 serious axe violations → 0 (hero/to-do label mismatch, scan button dark contrast, Filament placeholder contrast, empty row links) |
| `698e0d1` | `LAUNCH-DAY.md`, checklist ticks, run decisions |
| `aa6f1ca` | Flaky `MemberDashboardBTest` (failed on Fri/Sat) frozen on a Monday |
| `44b5f5a` | Error pages still render if the Vite build is missing (reviewer nit) |
| `d5c0871` | Hero console perf: fewer forced layouts (mobile TBT 2.2–3.4s → 0.9–1.5s) |
| `da397d8` | Brain, Roadmap, CLAUDE.md phase line |

## 4. Checks

- **Tests:** 1898 total, 1897 pass, 1 skip (SQLite, full suite on the final code).
- **Pint and build:** Pint passes; `npm run build` is OK.
- **Audits:** `composer audit` is clean after the patch; `npm audit --omit=dev` found 0 vulnerabilities.
- **MySQL 8.0.46** on the empty DB `cog_audio_test_release_check` (its name differs from the brief; see decision #2):
  - `migrate --seed`: 42 migrations, demo data in.
  - A second `migrate`: nothing to do.
  - `migrate:reset` + re-migrate: clean.
  - Dropped afterwards. The real `cog_audio` DB was never touched.
- **Caches:** `config:cache`, `route:cache`, `view:cache`, `event:cache` and `optimize` all OK, then cleared. No `env()` outside `config/`.
- **Queue and scheduler:** `schedule:list` shows `duty:send-reminders` and `announcements:publish-due`. The `failed_jobs` table exists; `queue:work` and `queue:retry` run.
- **Production mode** (`APP_ENV=production APP_DEBUG=false`):
  - `/dev/kit` and `/dev` return 404.
  - The branded 404 and 419 pages show with no stack trace.
  - Security headers are present.
  - `sitemap.xml` and `robots.txt` return 200.
- **Seeder guard:** on an empty production DB, `db:seed` makes 4 branches, 0 users and 0 applications. `ministry:create-super-admin` is covered by tests; it needs a real terminal (the password prompt cannot be piped).
- **Uploads:** only images and a 4 MB limit (tests). `gallery:thumbnails` created 6.
- **Public pages:** home, join and thanks have a title, description and Open Graph tags. Login and forgot-password are `noindex`.
- **Browser sweep** (4 roles × 28 pages × 360/834/1440 × light/dark, production build behind a gzip proxy):
  - Every page returned 200, with no sideways scroll and no console errors.
  - Screenshots are in `docs/release-v1/screens/` (local only).
- **Flows:**
  - `release_flows.py` 12/12: approve → set-password mail → new member home, accept a duty, borrow/return by scan, member denied at `/admin`, cross-branch user URL → 404.
  - `join_modal.py` 388/388 and `auth_redirect.py` 33/33.
- **axe** (homepage, join, login, member home, main admin screens): 0 serious or critical after the fixes.
- **Lighthouse** (local, gzip proxy + `artisan serve`, `APP_ENV=staging`):

  | | Performance | Accessibility | Best Practices | SEO |
  | --- | --- | --- | --- | --- |
  | Mobile | 73 / 78 / 74 / 77 (median ~75) | 97 | 100 | 69* |
  | Desktop | 99 | 97 | 100 | 69* |

  \*SEO fails only `is-crawlable`: non-production `robots.txt` disallows everything on purpose. In production it is crawlable; every other SEO audit passes.

## 5. Not fixed / blocked

- **Push blocked:** `git push -u origin release/v1` was denied by the permission settings. Run it yourself.
- **Mobile Performance is ~75, not 90.**
  - What is left: hero console main-thread work (TBT ~1.1s) and Speed Index ~3.8s, on a local PHP dev server.
  - Measure again on the live host (real web server, gzip, PHP-FPM) before deciding.
  - Next options are in the Backlog: render fewer channels on phones, start the meters after first interaction.
- **Accessibility 97 (`target-size`):** the hero MUTE/SOLO keys and pan knobs are under 24px after the 3D tilt. A hit-area padding fix was tried and Lighthouse still measures the projected size. Fixing it needs your layout choice: bigger keys or more spacing.
- **Large tracked files:** `docs/COG-Audio-Feature-Guide.pdf` (15 MB) and the design PNGs. Removing them from git needs your OK.

## 6. Decisions that need your OK

- [[admin-restyle-v2-owner-decisions]]: the 18 restyle questions (the "13" in the brief), all kept as built.
  - Orange warning badges.
  - Sidebar user menu stays at the bottom.
  - Branch-admin "Review join applications" header.
  - Row wording "Open" / "Review".
  - Draft announcements orange.
  - Reports without a header button.
  - Week board keeps red only for covers.
  - Dates without year or time on phones.
  - Training level colours.
  - "Being fixed" in dark red.
  - "Add training" header.
  - Services "Ended" in grey.
  - Shared gallery "View" and team greyed "Edit".
  - Sticky Save on phones.
  - Raw role names in the role select.
  - Sentence-case titles.
  - (Unused view and probe test already deleted.)
- [[release-v1-run-decisions]]:
  1. No `--no-ff` merge commit, because `git merge` is denied.
  2. MySQL check DB name `cog_audio_test_release_check`.
  3. Lighthouse run with `APP_ENV=staging`.
  4. Lighthouse and axe via temporary `npx`.
  5. Screenshots not committed.
  6. Error-page headings ("Lost signal", "Access restricted", "Session timed out", "Slow down", "We hit a snag", "Back shortly").
  7. Gear return reminders stay manual (scheduled reminder is in the Backlog).
  8. Large tracked files left as they are.
  9. e2e scripts updated and added.
- Still open from earlier runs: 6 Tagalog strings marked "TODO owner check" ([[tagalog-strings]]).

## 7. Content still missing

- Vision and mission (`MINISTRY_VISION` / `MINISTRY_MISSION`; empty shows "Coming soon").
- Church address (`MINISTRY_ADDRESS`; empty hides the map). Branch addresses go in Filament → Branches.
- Messenger link (`MINISTRY_MESSENGER_URL`; empty hides it).
- Years serving (`MINISTRY_YEARS_SERVING`; empty hides the stat).
- Team list: "Meet the Team" is off (`MINISTRY_SHOW_TEAM=false`). Turning it on with nobody featured shows "TODO: team member" placeholders, so feature members first.
- Real gallery photos and photo consent. Placeholder gallery and team rows seed in production; replace or delete them.
- Typical service length (homepage services TODO).

All of these are hidden or neutral when empty; no visitor sees a raw "TODO" with the default config.

## 8. Next

Review this report → push and merge `release/v1` into `main` → follow `LAUNCH-DAY.md`.
