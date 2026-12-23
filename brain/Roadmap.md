# Roadmap

Related: [[00-Index]], [[Project-Brief]], [[new-project-brief-adopted]], [[second-brief-merged]], [[public-layout]]

Work one phase at a time. A phase starts only after the previous one is marked done. Owner go-ahead before each phase.

| # | Phase | Status |
|---|-------|--------|
| 1 | Setup and homepage | done (2026-11-24) |
| 2 | Member accounts and roles | done (2a and 2b merged to main 2026-11-25) |
| 3 | Join applications | done (2026-11-25; slices 1-7 and final review, last commit cc05d36; merged into main; browser check at 360px and dark mode still owner-pending) |
| 4 | Duty roster | done (2026-11-26): v1, guest assign, v2a availability ([[duty-availability]]), v2b swaps ([[duty-swaps]]) all merged. See [[duty-roster]] |
| 5 | Notifications and reminders | done (2026-11-29): v1 duty notifications ([[duty-notifications]]) + v2 announcements ([[announcements]]) |
| 6 | Equipment, training, reports | done 2026-12-01 (equipment QR loans + scanner, training records, reports v1; owner browser/phone checks pending) |
| 7 | Production launch | code complete 2026-12-05. Ready branch is now `feature/mobile-perf` (contains `qa/full-check`, which contains `release/v1`, see [[release-v1]], plus `feature/mobile-pass`, see [[mobile-pass]], and the perf work in [[mobile-perf]]). Committed, not merged or pushed; owner phone check pending. Owner merges to main, then launch steps per `LAUNCH-DAY.md` and `docs/launch-checklist.md` (see [[prod-rehearsal-2026-12-05]], [[session-2026-12-05-finish-run]]). Code-ready 2026-12-01. Owner launch steps still open: (server, domain/HTTPS, prod .env, mail App Password, queue worker, cron, MySQL backup, manual super-admin via `php artisan ministry:create-super-admin`, phone smoke test, push) |

Simple UX phase 5 (equipment) built 2026-12-01 on `feature/simple-ux-equipment`, merged to main 2026-12-01, see [[simple-ux-equipment]]. Simple UX phase 6 (admin forms: plain training levels, one trainer field, announcement preview + Post now / Schedule / Save draft) built 2026-12-01 on `feature/simple-ux-admin-forms`, merged to main 2026-12-01, see [[simple-ux-admin-forms]].
Simple UX phase 7 (join and login wording, neutral duplicate-email message, why-text and rules for new passwords) built 2026-12-01 on `feature/simple-ux-join-login`, merged to main 2026-12-01 (last merge 150ff1f), see [[simple-ux-join-login]]. All Simple UX phases are merged to main.
Accounts redesign ([[accounts-platinum]], Platinum look for signed-in pages, decisions [[accounts-platinum-look]]) built 2026-12-11 on `feature/accounts-platinum`, all 7 slices reviewed, merged to main by the owner (PR 7, 2026-12-11); owner phone check pending.
Simple UX gap fixes (audit of the brief vs code: cover wording, race messages, member shortcuts, copy-week summary, undo toast, phone tabs) built 2026-12-02 on `feature/simple-ux-gaps`, NOT merged; owner check pending, see [[simple-ux-gaps]] and [[overnight-2026-12-02]].

Current: Phase 6 done 2026-12-01; Phase 7 code complete 2026-12-05, owner launch steps pending. Branch state: `main` is behind; `qa/full-check` holds the post-launch work; `feature/mobile-pass` is committed (not merged); `feature/mobile-perf` is committed on top (not merged). Phase 5 done 2026-11-29 (v1 duty notifications, v2 announcements). Phase 6: training records merged to main 2026-12-01 after owner browser check (see [[training-records]]). Reports v1 built 2026-12-01 on `feature/reports` (see [[reports]]).
Simple UX Phase 1 (shared kit) built 2026-12-01 on `feature/simple-ux-kit`, merged to main 2026-12-01; owner check of `/dev/kit` pending (see [[simple-ux]], [[simple-ux-kit]]). Simple UX Phase 2 (member home, `MemberTodo`) built 2026-12-01 on `feature/simple-ux-member-home`, merged to main 2026-12-01 (see [[simple-ux-member-home]]). Simple UX Phase 3 (admin inbox, `AdminTodo`) built 2026-12-01 on `feature/simple-ux-admin-inbox`, merged to main 2026-12-01 (see [[simple-ux-admin-inbox]]). Simple UX Phase 4 (duty flows: week board, two-button duty card, cover request) built 2026-12-01 on `feature/duty-ux-simple`, merged to main 2026-12-01; owner check pending (see [[duty-ux-simple]]).

Homepage maintenance (2026-11-30, branch `homepage-hero-redesign`, uncommitted, not pushed): Apply sheet fix and full-site audit, in progress, awaiting owner decisions. Blocked on push by composer audit (6 symfony advisories) and Lighthouse (not run). See [[join-modal-fix-and-audit]]. Phase status unchanged.

## Phase 1: Setup and Homepage
**Goal:** scaffold Laravel with required packages, build a mobile-first homepage.

- Added 2026-11-24 (owner request): dark mode for public pages. See [[dark-mode]].
- [x] Done 2026-11-24: services section v2 (next-service spotlight, day cards, folded weekly list, add-to-calendar and directions links; date window per service). Merged to main. See [[services-section-v2]].
- Moved 2026-11-24: Filament resources (Service, GalleryImage, ~~Faq~~ (obsolete: FAQ removed, see [[faq-removed]]), TeamMember) go to Phase 2; Phase 1 closes without them. See [[filament-resources-phase-2]].
- [x] Done 2026-11-24 (owner request): homepage hooks (impact strip, "One sound, many churches", stay updated, ~~FAQ hidden from homepage~~ obsolete: FAQ removed 2026-11-25, see [[faq-removed]]). Browser check pending. See [[homepage-hooks]], tasks in [[homepage-hooks-tasks]]. Phase 1 stays open until the browser check and MySQL are done.
- [x] Done 2026-11-24 (owner request): homepage theme polish (stage lighting, section rhythm, card consistency). Browser check at 360px and dark mode pending. See [[homepage-theme-polish]], [[card-style-and-section-rhythm]].
- [x] Done 2026-11-24 (owner request): gallery with real photos, captions and bento layout (merged to main, b3415eb). Still open: owner consent for everyone pictured before going live; re-run `GallerySeeder` on MySQL. See [[homepage-sections]]. Phase 1 stays open.
- [x] Done 2026-11-25 (owner request, branch `feature/remove-what-we-do`, commit 8867a58): "What We Do" section removed from the homepage, plus its navbar and footer links. Component file kept but unused. 434 tests (433 pass, 1 skipped). See [[what-we-do-removed]].
- [x] Done 2026-11-25 (branch `fix/wide-screen-layout`, commit 0872038, unmerged; from `feature/remove-what-we-do`): wide-screen balance on `/` (root font scales at 1920px and 2400px; hero photo in a capped frame so the wordmark stays beside the text). Checked at 360 to 2760px, light and dark; 434 tests (433 pass, 1 skipped). Owner wide-screen check pending. See [[homepage-theme-polish]] slice G.
- [x] Done 2026-11-24 (branch `feature/what-we-do-cards`, commits 8d2e5e5, 81ab9a8, 287a5c9): What We Do is now an interactive role picker (4 tabs: FOH, Monitors, Livestream, Stage Tech; one panel with summary and detail; WAI-ARIA tabs, keyboard support). Replaces the earlier 2x2 card grid (8d2e5e5, now superseded). Checked with Playwright at 1280px light, 360px dark, and keyboard; reviewer clean; 146 tests (145 pass, 1 skipped). Owner to check the wording. See [[homepage-theme-polish]] slice E.
- [x] Done 2026-11-24 (owner request): light-mode polish (softer background #EEF2F7, darker muted text and borders, Our Churches and Join Us now light in light mode; hero ends on a crisp edge in light mode instead of a dark-to-light fade; cards white in light mode; light-mode glows, beams and vignettes cut to about a third; footer glow dark-only; Impact stats in white cards with gradient numbers; Join Us is a deep-blue band (light) with crisp white sound-wave rings and a white button; service day cards centred; dark mode otherwise unchanged). Branch `feature/light-mode-polish`. See [[stage-palette]].
- Done 2026-11-24: Playwright check at 360px, light + dark: no horizontal overflow, no console errors, all 10 sections render, theme follows device and toggle persists, gallery images load, mobile menu works. Owner-pending (non-blocking): What We Do wording, gallery photo consent before live, ~~Marilag FB link~~ (resolved 2026-11-25: Marilag is not a branch, see [[marilag-is-dasma-subdivision]]), COG Dasma own FB page?
- [x] Done 2026-11-25 (merged to main, merge 1bc4ff0): homepage audit (impeccable, 360-2760px, light and dark) scored 14/20. Items 1-6 fixed. Items 7-9 parked in [[Backlog]]. Report saved in `.impeccable/audit/` (not committed; owner to decide commit vs `.gitignore`). See [[homepage-theme-polish]] slice H.
- [x] Done 2026-11-25 (branch `fix/gallery-image-performance`, commits eaa4fdf, fdb12f1, b0881a1, merged to main 1bc4ff0): gallery WebP thumbnails made with PHP GD (800 and 1600px tiers), srcset in the grid, lazy grid. Backfill needed on production (see Phase 7). See [[gallery-thumbnails-gd]] and [[homepage-theme-polish]] slice I.
- [x] Done 2026-11-25 (branch `fix/mobile-polish`, commit 07d7f29, merged to main 1bc4ff0): mobile polish: 44px tap targets on church and calendar/directions links, `text-wrap: pretty`, light-mode church-logo watermark removed, hero pill on one line at 320-360px, equal-width Sunday time chips. See [[homepage-theme-polish]] slice J.
- Tests after these three fixes: 447 total (446 pass, 1 skipped). Reviewer run; must-fix items addressed. Browser check at 360px and wide screens still owner-pending.
- [x] Done 2026-11-25 (branch `fix/audit-backlog`, commits 4354f9f and f307974, merging to main): homepage audit backlog items 7-9 (fewer eyebrows, solid impact numbers, neutral dark hover glows, hero frame cap, targeted reduced motion). Reviewer clean; 447 tests (446 pass, 1 skipped). Owner browser check at 360px and dark mode still pending. See [[homepage-theme-polish]] slice K.

- [x] Done 2026-11-27 (Phase 1 follow-up, branch `feature/homepage-redesign`, pending owner check): homepage redesign "console at night, but clean". New section order, console brand (Schibsted Grotesk, JetBrains Mono, blue LEDs), 3D dLive-style hero, GSAP/Lenis motion (desktop only). Lighthouse desktop 97/100/100/100, mobile 89/98/100/100 (local). Tests 1011 (1010 pass, 1 skipped). Owner check still pending on a real GPU desktop and on a phone. Current phase stays 5. See [[homepage-redesign]], [[homepage-console-brand]], [[motion-and-3d-packages]].
- [ ] In progress 2026-11-29 (Phase 1 follow-up, branch `feature/homepage-redesign`): hero master fix (bugs, 100svh layout per breakpoint, light/dark palette site-wide, navy dark mode). Absorbs mobile-pass slice 3 and the skipped eye-comfort feature. See [[hero-master-fix]], [[hero-master-fix-tasks]], [[dark-palette-navy]].
- [x] Done 2026-11-29 (Phase 1 follow-up, branch `feature/homepage-redesign`, commits 634565b to 8c3c50e, not pushed; pending owner sign-off): hero CSS console. The CSS console is the hero visual on all sizes; the 3D desk is off (`DESK_3D = false`). See [[hero-css-console]], [[hero-css-console-tasks]]. Extended 2026-11-29 (commit c1d09b2): desktop layout per owner design, marquee redesign, self-hosted fonts ([[self-hosted-fonts]]), mobile perf 85.
- [x] Done 2026-11-29 (Phase 1 follow-up, branch `homepage-hero-redesign`, pending push): controllable console hero (16 channels, faders, scenes, EQ, Web Audio sound, light/dark). 1068 tests (1067 pass, 1 skipped). See [[hero-controllable-console]], [[console-hero-color-exception]].
- [x] Done 2026-11-30 (Phase 1 follow-up, branch `homepage-hero-redesign`, commit 1768963): controllable console gap-fix pass (sound voicing, hold-when-hidden, fit formula, challenge fix, challenge pill in the CTA row). Pest 1067 pass / 1 skip; Playwright audio 106/106; phone fit 138/138. Hold behaviour awaits owner sign-off. See [[hero-controllable-console]], [[Backlog]].
- [x] Done 2026-11-29 (Phase 1 follow-up, branch `homepage-hero-redesign`, commits 59a3961, 3043d1b, dceeb3c, 5c4524f, 324ab75, f80c02a, not pushed; pending owner check and push): homepage full improvement. Live/next service window, 3-step join form with new join columns and notifications, path-to-serve stepper, schedule LIVE/NEXT and .ics, header scroll-spy, hero fixes, light and dark CSS console, palette tokens. 1067 tests (1066 pass, 1 skipped). Lighthouse mobile 73 on `artisan serve` (no gzip), 85 on a gzip snapshot. Owner decides whether 73 blocks the push. See [[homepage-full-improvement]], [[homepage-full-improvement-decisions]], [[Backlog]].
- [x] Done 2026-11-30 (Phase 3 follow-up, homepage, branch `homepage-hero-redesign`, merged to main): Apply flow v2. 3-step Apply sheet (roles, contact and "Your church", availability and special events, consent) with success screen; bottom sheet on phones, centred modal from 640px; draft saved locally; additive migration `2026_11_30_100000` (roles JSON, special_events). Fixes the sheet trapped in the Join section on phones and tablets. Browser QA: `tests/e2e/join_modal.py` (6 viewports x light and dark). Phase status unchanged. See [[apply-flow-v2]], [[apply-sheet-teleport]], [[apply-flow-owner-choices-2026-11-30]], [[Backlog]].

### Tasks
1. [x] Scaffold Laravel (latest stable) + Tailwind, Alpine, Filament, Spatie Permission, Breeze Blade, Pest; commit
   - Done 2026-11-24. Laravel 13.43, PHP 8.6, Breeze 2.4 Blade, Pest 5.3, Filament 5.12 (`/admin`; `canAccessPanel` returns false until Phase 2), Spatie Permission 8.5 (teams off, `HasRoles` on `User`, no roles yet), Pint, Tailwind 3.4 ([[tailwind-v3-with-breeze]]), Alpine 3, Vite.
2. [x] Base layout: header, navigation, footer; theme tokens (background, surface, text, primary, accent); Inter font
   - Done 2026-11-24. See [[public-layout]]. Tests: 41 total (40 pass, 1 skipped until `public/images/logo.png` exists). Checked at 360px, 1024px and 1280px. Reviewer run, issues fixed.
3. [x] Done 2026-11-24: Homepage sections as Blade components (in order): hero, about us, what we do, meet the team (config flag, OFF by default), upcoming services, gallery, join us, FAQ, contact, footer; commit per section group. Spec: [[homepage-sections]]. Browser check at 360px and dark mode passed (see the Done line above).
4. [x] Services model, migration, seeder (main ministry schedule). Done via slice 1 of [[homepage-sections]]. Services seeded for COG Dasmariñas only.
5. [x] `gallery_images`, ~~`faqs`~~ (obsolete: FAQ removed, see [[faq-removed]]), `team_members` tables + seeders with placeholder data (team: `is_featured` flag, full-time first). Done via slice 1 of [[homepage-sections]].
6. Semantic HTML and alt text now. SEO basics (meta, Open Graph, sitemap) can wait for the Phase 7 pass
7. [x] Done 2026-11-24: Mobile check at 360px; ensure responsive design
   - ~~Mobile check at 375px~~ (superseded 2026-11-24 by [[second-brief-merged]])

### Carry-over (already done)
- [x] Brain (Obsidian vault) set up
- [x] Subagents in `.claude/agents/`

### Still open
- [x] Git repo initialization
- [x] Git workflow and first feature branch (`feature/setup`)
- [x] `.env` and `.env.example` setup
- [x] MySQL connection (done 2026-11-24): MySQL80 service was set to Manual start, so it stopped after every reboot (no crashes in log). Now Automatic. App uses a dedicated local user `cog_audio` (temporary dev password in `.env` only; root untouched) with rights on `cog_audio` and `cog_audio_test%`. `migrate:fresh --seed` ran OK.

### Decisions (Phase 1)
- [[tailwind-v3-with-breeze]]: Tailwind v3 kept because Breeze 2.4 requires it
- [[primary-dark-contrast-token]]: new `primary-dark` token for white text on filled backgrounds
- [[menu-breakpoint-lg]]: full menu from 1024px, hamburger below
- [[footer-tagline]]: approved tagline, stored in config

## Phase 2: Member Accounts and Roles
**Goal:** set up authentication, roles, and branch scoping so members can log in and admins can manage the organization.

Status: done. 2a and 2b merged to main 2026-11-25. Split into two parts (owner decision, 2026-11-24). Spec: [[member-accounts-roles]]. Tasks: [[member-accounts-roles-tasks]].
- **2a Security core:** `branch_id` on users, Spatie roles, demo seed, `ministry:create-super-admin` command, register route removed, route throttles, `canAccessPanel`, `Gate::before`, `BelongsToBranch` scope, `AssignRole` action, Service and User policies, tests, themed auth screens. Decision: [[super-admin-via-artisan-command]].
- **2b Filament screens:** Service, GalleryImage, TeamMember, ~~Faq~~ (obsolete: FAQ removed, see [[faq-removed]]), Branch, and User resources. The "Our churches" list moves from config to the `branches` table (nullable `facebook_url`).
- [x] **Add-on done 2026-11-25** (built and reviewed on `feature/temp-password`; merge pending owner OK): temporary passwords and forced password change, plus branch-style demo emails. See [[temp-password]], [[temp-password-tasks]].
- [x] **Add-on before Phase 3 (owner decision 2026-11-25): member and admin dashboards** (`feature/dashboards`, done, merged to main 2026-11-25). Slices 1-4 built, reviewed, fixed (369 tests, 368 pass, 1 pre-existing skip); browser-checked at 360px and dark mode. Slice 5 (pending applications widget) is built during Phase 3. See [[dashboards]], [[dashboards-tasks]], [[filament-widget-styling]].
- [x] **Add-on before Phase 3 (owner request 2026-11-25): admin resources polish** (`feature/admin-resources-polish`, merged to main 2026-11-25). Team, Services, Gallery and Branches resources restyled like Users (f20bccd); FAQ resource removed (see [[faq-removed]]). 409 tests pass. Browser check at 360px still open. See [[admin-resources-polish]].
- [x] **UI polish add-on before Phase 3 (owner request 2026-11-25): loading states.** Progress bar and view transitions, image skeletons, submit guard, admin widget skeletons, scroll reveal. Merged to main 2026-11-25; 403 tests (402 pass, 1 pre-existing skip). See [[loading-states]], [[loading-states-approach]], [[loading-states-tasks]].

### Tasks
- Breeze Blade login/register; accounts created by approval only (no open signup)
- [x] Done 2026-11-25 (2a): disable the Breeze `/register` route (approval-only accounts)
- [x] Done 2026-11-25 (2a): implement `canAccessPanel` on `User` for Filament (`/admin` by role)
- [x] Done 2026-11-25 (2b): Filament resources: Service, GalleryImage, ~~Faq~~ (obsolete: FAQ removed, see [[faq-removed]]), TeamMember, Branch, User (moved from Phase 1 on 2026-11-24, see [[filament-resources-phase-2]]). Service resource needs a friendly error for the unique branch/day/time slot (from [[Backlog]]). Service resource: include starts_on/ends_on fields, branch-scoped for branch-head (see [[services-section-v2]], [[service-date-window]]).
- [x] Done 2026-11-25 (2a): `branches` table with seeder (main + 4 satellites)
- [x] Done 2026-11-25 (2a): Spatie Permission: roles `super-admin` (project owner only), `branch-head` (admin of one branch), `branch-admin` (applications and roster for one branch; cannot assign roles), `member`
- [x] Done 2026-11-25 (2a): Super-admin and branch-head seeders with fake data (`DemoUserSeeder`, local and testing only)
- Member profile page (view own info)
  - [x] Done 2026-11-25 (2a): profile shows read-only branch and role
- [x] Done 2026-11-25 (2a): `/admin` reachable only by users with a role
- [x] Done 2026-11-25 (2a): Rate limit login and password reset
- Tests:
  - [x] Done 2026-11-25 (2a): role checks, branch-scoped queries
  - [x] Done 2026-11-25 (2a): members cannot escalate roles; super-admin is the only one who assigns roles
  - [x] Done 2026-11-25 (2a): a branch-head cannot assign roles
  - [x] Done 2026-11-25 (2a): unauthorized access, role escalation, cross-branch access, mass assignment

### Notes
- Phased before Join Applications (Phase 3) because applications need branch-head login and Filament access.
- Spatie teams feature: not used (keep `branch_id` + Policies + query scopes). Revisit before this phase starts if owner wants it (see [[Backlog]]).

## Phase 3: Join Applications
**Goal:** public application form, branch approval, email notifications.

Status: done (2026-11-25). Slices 1-7 and final review done; tests 552 total, 551 passed, 1 skipped (pre-existing). Owner browser check at 360px and dark mode still pending. Spec: [[join-applications]]. Tasks: [[join-applications-tasks]]. Owner decisions: [[join-application-rules]].

### Tasks
- Public application form fields:
  - full name, age, contact number, email
  - Facebook profile link (optional)
  - branch dropdown
  - interest areas checkboxes: FOH, Monitors, Livestream, Stage Tech, Other
  - experience, availability
  - consent checkbox
- `join_applications` table: status pending/approved/rejected
- Honeypot field + rate limiting
- Queued email to that branch's branch-head, branch-admin, and super-admin when a new application arrives
- Filament: list with filters by branch and status; view, approve, reject
- Approve creates a user account (member role) and sends a set-password email
- ~~Replace the temporary homepage "Join Us" Google Form link with the in-app form~~ (done 7bc1fad, Slice 6; `ministry.join_form_url` / `MINISTRY_JOIN_FORM_URL` retired). See [[join-form-link]] (obsolete) and [[homepage-sections]].
- Tests: saved, email queued, branch-head cannot see another branch's applications, approval creates account
- ~~Old field list: age range, audio/tech experience, message~~ (superseded 2026-11-24 by [[second-brief-merged]])

## Phase 4: Duty Roster
**Goal:** event and duty management with swaps, availability, and member acceptance workflow.

Status: done (2026-11-26).

- Duty roster v1 merged to main 2026-11-26; guest assign (typed guest name) merged 2026-11-26; v2a availability done and merged 2026-11-26 (see [[duty-availability]]); v2b swaps done and merged 2026-11-26, spec [[duty-swaps]], tasks [[duty-swaps-tasks]]. See [[duty-guest-assign]].
- [x] Follow-up done (2026-11-26, branch `feature/admin-dashboard`, merged to main; 916 tests, 915 pass, 1 skipped): admin dashboard and admins-only-manage rule. See [[admin-dashboard]], tasks in [[admin-dashboard-tasks]], decision [[admins-manage-not-serve]].

### Tasks
- `events` model, migration: date, time, branch, type (Sunday Service, Revival Night, etc.)
- `duty_assignments` with statuses: assigned/accepted/declined/swap-requested/swapped
- Service classes with business logic
- Filament roster builder for branch-head and branch-admin (assign duties)
- Members accept/decline/swap via dashboard
- Dashboard: next duties, upcoming services, announcements, member's branch

### Roster rules (write Pest tests BEFORE the enforcing code)
- No double-assign at the same event time
- Cannot assign a duty the member declined
- A swap cannot leave an event without its required duties
- Swaps stay within the branch unless super-admin approves
- Availability is respected
- A swap completes only when another eligible member accepts AND a branch-admin approves (the other admin when the approver offered/claimed it; a single-admin branch may self-approve; super-admin always can)

### Tests
- Rules above, swap workflow, permission checks

## Phase 5: Notifications and Reminders
**Goal:** in-app + email notifications for assignments, swaps, announcements; scheduled reminders.

v1 duty notifications done 2026-11-26 (branch feature/duty-notifications, merged to main locally), see [[duty-notifications]] and [[dashboard-ux-polish]]. Phase 5 v2 announcements done 2026-11-29 (branch `feature/announcements`, last commit 83a9172), see [[announcements]] and [[announcements-tasks]]. Phase 5 is done.

### Tasks
- In-app notifications (Laravel's `Notification` and `Notifiable`)
- Email notifications per trigger (new assignment, swap approved, announcement)
- Queued job for email (Laravel `Queue`)
- Scheduled reminders (Laravel `Schedule`): day before and 2 hours before each assigned duty
- Announcements posted by branch-admins, shown on dashboard, optional email blast
- Tests per trigger

## Phase 6: Equipment, Training, Reports
**Goal:** plan only when reached; do not build earlier. Needs owner planning before any build (Phase 5 done 2026-11-29).

- Equipment QR borrow and return: v1 built 2026-11-30 on `feature/equipment-qr-loans` (merged to main 2026-12-01, owner check pending); owner answered open questions 2026-11-30; admin "Return for them" added. See [[equipment-qr-loans]], tasks in [[equipment-qr-loans-tasks]].
- Planned 2026-12-01 (owner request): in-app "Scan gear" scanner for members (v2). Built 2026-12-01 on `feature/equipment-scanner`, merged to main 2026-12-01, phone check pending (HTTPS tunnel on Android and iPhone). See [[equipment-in-app-scanner]], tasks in [[equipment-in-app-scanner-tasks]].

- Reports v1 (built 2026-12-01 on `feature/reports`; owner browser check pending): admin Reports page with CSV downloads. See [[reports]], tasks in [[reports-tasks]]. v2 parked in [[Backlog]].

- Add-on (2026-12-21): virtual basic training for members (orientation gate, mixer simulator, guided lessons, dashboard). v1 in progress on `feature/virtual-basic-training`, uncommitted; owner check and Audio Head review pending. See [[virtual-basic-training]], tasks in [[virtual-basic-training-tasks]]. v2 (admin and records, certificates) planned, see [[training-v1-v2-split]].
- Mixer look (2026-12-22): PC layout from owner sketch, green/yellow/red strip meters ([[mixer-meter-green-exception]]), USB-style "Your song" card. Commit cebe0962, PR #102 open, not merged; owner check pending. See [[virtual-basic-training]], [[mixer-song-sources]].

### Notes from second brief (not planned yet)
- Equipment per branch: name, status, location, last checked
- Training records: member, skill, date, trainer. Built 2026-12-01 on `feature/training-records` (owner browser check OK, merged to main 2026-12-01). See [[training-records]], tasks in [[training-records-tasks]].
- Reports: duty attendance, accepted vs declined, members per duty type, CSV export

## Phase 7: Production Launch
**Goal:** harden security, performance, and deployment readiness.

### Done 2026-12-01 (code-ready; commits 8ce0da8, bbf0b82, eb9c85c, 5fb0769, d4b5e57, 7591cb0, c9e476f; tests 1616 pass / 1 skip)
- Security hardening: `SecurityHeaders` middleware on web and Filament panel (X-Frame-Options SAMEORIGIN, nosniff, Referrer-Policy, Permissions-Policy camera=self, HSTS in production over HTTPS only). No CSP in v1, see [[no-csp-v1]].
- `URL::forceHttps` in production. The web server must also redirect http to https.
- `TRUSTED_PROXIES` read via `config('ministry.trusted_proxies')` and applied with `TrustProxies::at`.
- Secure session cookie in production.
- Demo seeders skip in production unless `SEED_DEMO=true`. Gallery and team placeholders still seed; owner replaces them.
- Session driver recommendation: `file`. The old `session:prune` note below is wrong (not a Laravel command).
- SEO: `/sitemap.xml` (home and `/join`) and env-aware `/robots.txt`. Both cookie-less.
- Docs: `DEPLOY.md`, `PRODUCTION-CHECKLIST.md`, `RUNBOOK.md`.
- A11y pass: meta descriptions on login and forgot-password, heading order on the member cover card, hero console label contrast.
- Filament 5.12.0 to 5.12.3 security patch (13 advisories). `composer audit` clean, `npm audit` 0.
- Lighthouse not measured (not installed; local LCP ~560ms). Owner runs Lighthouse on production.
- Post-launch UX (2026-12-03): Member dashboard B done on `feature/member-dashboard-b` (pins, phone/tablet/PC layouts), NOT merged; awaiting owner browser check and merge. See [[member-dashboard-b]]. Next: prompt 2 (`docs/admin-dashboard-prompt.md`), starts only after this merge.
- Post-launch UX (2026-12-03): Admin dashboard mix done on `feature/admin-dashboard-mix` (admin home on `/dashboard`, To do per row, Seen by, gear reminder, week board phone view), NOT merged; awaiting owner merge. See [[admin-dashboard-mix]], tasks in [[admin-dashboard-mix-tasks]]. Account settings v1 done 2026-12-03 on `feature/account-settings` (branched from the dashboard branch, NOT merged; reviewer fixes in 42dcb01, suite 1777 passed, 1 skipped; merge after [[admin-dashboard-mix]]), see [[account-settings]] and [[theme-sync-account]].
- Post-launch UX (2026-12-04): Admin panel restyle built on `feature/admin-panel-restyle` (branched from `feature/account-settings`), whole `/admin` panel skinned, `/admin` home = shared overview, admins land on `/admin`. Uncommitted, NOT merged; reviewed, owner check + merge pending. See [[admin-panel-restyle]], tasks in [[admin-panel-restyle-tasks]]. Menu regroup (Roster, Gear & Training, Setup) committed as 245bf7e on the same branch, 2026-12-04; suite 1832 tests (1831 passed, 1 skipped, 0 failed); not merged.
- Post-launch UX (2026-12-04): Admin panel restyle v2 (per-screen restyle of every `/admin` list and form, slices S1-S7, commits e42078b to 64382ed on `feature/admin-panel-restyle`) built, awaiting owner review + reviewer fixes; suite 1884 passed, 1 skipped; pint clean; not merged. 13 owner decisions still PENDING. See [[admin-restyle-v2]] and [[admin-panel-restyle]].
- Post-v1 (2026-12-04): Duty response alerts and private member messages built on `feature/duty-response-alerts` (from `release/v1`), done and reviewed, uncommitted; owner browser check (phone, tablet, PC, light and dark) and commit pending. Exact sent time on notifications, `DutyAccepted` to admins, private messages to one member (pin, bell, email, "Got it"), admin "Duty replies" card with Email and Send message. Suite 1953 (1952 pass, 1 skip). See [[duty-response-alerts]], [[duty-response-alerts-decisions]] (8 items NEEDS OWNER CONFIRMATION). Phase status unchanged.
- Post-v1 (2026-12-04): Live notification pop-up (polling) built and reviewed on `feature/duty-response-alerts` (on top of duty-response-alerts), uncommitted; suite 1973 (1972 pass, 1 skip), pint clean, build ok. Checks every 20s (`GET /notifications/live`), bell badge and toast pop-ups, stops after 15 min idle. Owner browser check (phone, tablet, PC, light and dark) and commit pending. Needs a running queue worker to see new notifications (see [[live-notifications-decisions]]). See [[live-notifications]], tasks in [[live-notifications-tasks]]. Phase status unchanged.

- Post-launch UX (2026-12-09): `/login` immersive redesign built on `feature/login-immersive` (uncommitted, awaiting owner review). Brand exception for `/login` only, see [[login-immersive-exception]] and [[login-immersive]]. Other auth pages unchanged.
- Post-launch UX (2026-12-09): Clean Platinum theme for `/` and `/login` pushed on `feature/clean-platinum-theme` (82a61fd, 2ef047d, 22342e1). PR #2 open against main, NOT merged (owner merges): https://github.com/Loucho09/cog-audio-ministry/pull/2. Merge blockers: 360px real-phone check, on-screen keyboard focus check. See [[clean-platinum-theme]]. Full suite green since 151b6dd.
- Post-launch UX (2026-12-09): forgot and reset password pages use the immersive Platinum layout, shared password field, favicon on every layout. Commit 151b6dd on `feature/clean-platinum-theme`, PR #2 open, not merged; suite 2,375 passed (2 skipped). Owner merges, then phone smoke test. See [[password-pages-immersive]], [[clean-platinum-theme]]. Brave theme-toggle crash fix (commit 1fb309c, on main) in [[brave-theme-crash-fix]].
- **Merged and live (2026-12-09):** PR #2 merged into main as `bff309a` and deployed to production by the owner. Checked live: favicon on `/login`, new `/forgot-password`. Owner phone smoke test still to do (360px, keyboard focus, reset email).
- Admins (2026-12-09): super-admin and 5 branch-admins created on production via Laravel Cloud commands (`ministry:create-super-admin`, `RoleSeeder`, a one-off tinker script that sets a random password and emails the invite set-password link). Emails are not recorded in the repo. Owner chose **super-admin only** for account control: no shared recovery inbox; locked-out admins use `/forgot-password`, or the super-admin fixes their email in `/admin`. The recovery-email feature stays parked, unmerged, on `feature/recovery-email`.
- Post-launch UX (2026-12-10): Roster export + Week board refresh built on `feature/roster-export` (committed through e508fa9, pushed; owner check pending; suite 2646, 0 fail). See [[roster-export]].
- Security (2026-12-10): audit run-7 over `6a6e94a..efb809f`: 0 confirmed, 1 needs_validation (CSV cell split), fixed in e508fa9; run-5 leads resolved (eca6943). See [[security-audit-run-7-2026-12-10]] and [[csv-writers-rfc-4180-escape]]. Parked items in [[Backlog]].
- Security (2026-12-11): audit run-8 over `efb809f..d6357f3`: 0 confirmed, 1 needs_validation (CSV `;` split), fixed on `fix/csv-semicolon-guard`, owner merges. See [[security-audit-run-8-2026-12-11]].
- **Owner next steps (2026-12-10), in order:**
  1. Run `php artisan migrate` locally (adds `events.preacher` and `events.slot_label`).
  2. Merge `feature/remove-admin-login`, then `feature/roster-export`, into `main`.
  3. Deploy, then run `php artisan migrate --force` on production.
  4. Phone check of `/roster` (375px: week board, picker, export sheet).
- Status (2026-12-09, before merge): `feature/clean-platinum-theme` at d9b135e, local and origin in sync. Full suite 2373 passed, 2 skipped, 0 failed (619s); Pint passes. PR #2 still awaiting owner review and merge. Earlier run showed 4 trusted-hosts / HSTS failures that did not reproduce (see [[Backlog]] "Test suite notes"). Brave hotfix `1fb309c` fast-forward merged to main and pushed by the owner.
- Post-launch (2026-12-09): recovery email feature built (secure-your-account setup, verify link, Settings security section, forgot password to both emails, Filament clear action, `security_events`). Full suite 2444 (2442 pass, 2 skip). Done. See [[recovery-email]], [[recovery-email-decisions]].
- Post-launch (2026-12-09): member contact phone built (`feature/member-phone`, based on `feature/recovery-email`). Full suite 2470 (2468 pass, 2 skip), Pint clean. Done. See [[member-phone]], [[member-phone-contact-only]].
- Owner decision (2026-12-09, later): recovery email un-parked. Owner asked for a recovery email and phone in settings and chose "keep the earlier recovery-email build + add phone"; both ship together in PR #4 open: https://github.com/Loucho09/cog-audio-ministry/pull/4, not merged (owner merges). After deploy every admin must verify a recovery email before `/admin`.
- Post-launch (2026-12-09): PR #4 (https://github.com/Loucho09/cog-audio-ministry/pull/4) audited (run-5); audit fixes and break-glass command `ministry:recovery-grace` added; awaiting owner merge. See [[recovery-email]].
- Post-launch UX (2026-12-08): V14 app redesign built on `feature/app-redesign-v14` (S1-S7 done; spec [[app-redesign-v14]], log [[app-redesign-v14-log]]). Member pages, `/roster`, `/admin` panel and reports restyled; no logic, routes or permissions changed. Reviewer clean; suite 2313 (2311 pass, 2 skip). Not merged; owner browser check and merge pending.
- Post-launch UX (2026-12-11): service spots on the week board (set default spots for one or several services, Undo) built on `feature/service-spots`, committed, owner merges; full suite 2923 passed, 2 skipped. See [[service-spots]], tasks in [[service-spots-tasks]].
- Post-launch UX (2026-12-09): simple roster built on `feature/simple-roster` (from `feature/member-phone`): event kinds (regular, special, ministry), Add event sheet on `/roster`, three step cards, seat sheet with Remove and Change person. Done, uncommitted, awaiting owner check and commit. Full suite after slice F fixes: 2565 (2563 pass, 2 skip, 0 fail). See [[simple-roster]], [[event-kinds]].
- Post-launch fix (2026-12-11): Team section and photo storage fixed on `fix/team-and-photos`, built, reviewed and committed. The section shows when someone is featured and published ([[team-section-shows-itself]]); photos go to a bucket via `PHOTO_DISK` ([[package-flysystem-s3]]). Owner merge and Laravel Cloud bucket pending. See [[team-and-photo-fix]].
- Post-launch (2026-12-11): regular volunteers built on `feature/regular-volunteers` (on top of `fix/team-and-photos`; merge that first), reviewed, owner check pending. See [[regular-volunteers]].
- Post-launch (2026-12-11): regulars are accepted automatically (no "Please reply" for regular dates; "I can't" still works until the service starts) built and reviewed on `feature/regulars-auto-accept` (on top of `feature/phone-push`); owner check pending. See [[regular-volunteers]], [[regular-volunteers-decisions]].
- Post-launch (2026-12-11): Android app with a loud duty alarm, slice 1 (proof) done on `feature/android-app` (on top of `feature/regulars-auto-accept`): all six checks work on the emulator. Next: server part. See [[android-app]].
- Post-launch (2026-12-12): Android app slice 2 (server: pairing, duty list, `alarm_phones` table, `/app` routes, connect page) built and reviewed on `feature/android-app`; owner check pending. Next: slice 3, the alarm inside the app. See [[android-app]], [[android-app-decisions]].
- Post-launch (2026-12-12): Android app slice 3 (duty alarm inside the app) built, reviewed and tried on an Android 16 emulator on `feature/android-app`; real phones not yet tested. Next: slice 4 (screens). See [[android-app]], [[android-app-decisions]].
- Post-launch (2026-12-12): Android app slice 4 (screens: Settings card, install steps, "One more step" page, app ringing and alarm screens, version 0.3) built and reviewed on `feature/android-app`; owner check pending. Next: slice 5 (final review, release and install guide). See [[android-app]], [[android-app-decisions]].
- Post-launch (2026-12-12): Android app slice 5 (final review, release signing, `android/RELEASE.md` owner guide) done on `feature/android-app`. All five slices built; ready for a real-phone test; owner steps pending (push and merge, migrate, `TRUSTED_PROXIES`, signing key, `ANDROID_CERT_SHA256`, signed APK online, real-phone test, then `ANDROID_DOWNLOAD_URL` and `ANDROID_VERSION`). See [[android-app]], [[android-app-decisions]].
- Post-launch planned (2026-12-11): phone app with push. Not started; see [[Backlog]] section "Planned next (owner, 2026-12-11)".
- Post-launch (2026-12-11): phone messages step 1 built and reviewed on `feature/phone-push` (on top of `feature/regular-volunteers`): bell messages also go to the phone (web push, Android and iPhone). Real phone test on the live site pending; production steps in `DEPLOY.md` "Phone messages". See [[phone-push]], decisions [[phone-push-decisions]]. Next: step 2, Android app with a 2-hour duty alarm, own spec later.

### Full QA run (2026-12-04/05): done on `qa/full-check`, not merged
- Full QA run finished on branch `qa/full-check` (not merged to main; owner merges after checks). Log: [[qa-full-progress]]. Choices needing owner sign-off: [[qa-full-decisions]] (checklist at the top of the run section).
- Owner checks pending: browser check of live notifications, Tagalog strings (TODO owner), gear and roster wording, no-store on signed-in pages, super-admin personal-ability 403s, reminder wording.

### Release v1 run (2026-12-04): code complete, release/v1 ready, owner launch steps pending
Final report: [[release-v1]]. Run choices: [[release-v1-run-decisions]]. Progress log: [[release-v1-progress]].
- Branch `release/v1` = main + admin-dashboard-mix + account-settings + admin-panel-restyle (not yet merged to main).
- Branded error pages: 403, 404, 419, 429, 500, 503.
- Security patch: laravel/framework 13.45.0 (advisory GHSA-c25c-x5r7-2v5m). See [[laravel-security-patch-2026-12-04]].
- A11y: axe serious fixes (27 down to 1; the last one is the hero keys target size, owner decision).
- Hero console perf fix: mobile Lighthouse about 75 locally, desktop 99.
- MySQL 8.0.46: migrate and seed check clean.
- `LAUNCH-DAY.md` added; `DEPLOY.md` and the checklist updated.
- E2E scripts: `tests/e2e/release_sweep.py` and `tests/e2e/release_flows.py`.
- Admin restyle v2 choices: [[admin-restyle-v2-owner-decisions]] (NEEDS OWNER CONFIRMATION).

### Pre-launch safety gate (2026-12-05): branch `chore/ai-safety-rules`, not merged
- Security-audit skill, AI safety rules, throttle on write routes. See [[security-audit-skill-and-ai-safety-rules]]. Run the `PRE-LAUNCH.md` gate before deploy.
- Open pre-launch item: Privacy Policy, Terms and cookie notice pages (not built). See [[Backlog]].
- Homepage (2026-12-08): immersive homepage synced to the approved reference `docs/design/homepage-immersive/3d.html` (see [[homepage-immersive]], [[homepage-immersive-3d]]). Merged into `feature/app-redesign-v14` 2026-12-08 (theme-switch blink fix and VS Code browser crossfade included); owner browser check pending.
- Homepage churches map (2026-12-08): "map of light" with OSM map, live Google preview and branch map fields in Filament. Done, committed 2c2b38a on `feature/app-redesign-v14`; not pushed or merged; owner check pending. See [[homepage-churches-map]].
- Post-launch UX (2026-12-23): Site unify and polish v1 (public pages) done on `claude/confident-ritchie-iqryvk`, not merged; owner check pending. See [[site-unify-polish]], [[public-site-immersive-look]].
- Post-launch UX (2026-12-23): Members' area premium look built on `claude/confident-ritchie-iqryvk`, not merged; owner approved the look 2026-12-23. See [[members-premium-look]], decision [[members-premium-look]].

### Tasks
- Accessibility, SEO (meta per page, Open Graph, sitemap), and performance pass. Target Lighthouse 90+
- Check `text-primary` contrast for small text (e.g., the "DASMARIÑAS" eyebrow on the placeholder page); see [[primary-dark-contrast-token]]
- ~~Self-host the Inter font (see [[Backlog]])~~ superseded 2026-11-24
- Self-host Montserrat and Mrs Saint Delafield (see [[Backlog]], [[typography-matches-logo]])
- **Gallery thumbnails deploy step (2026-11-25):** run `php artisan gallery:thumbnails` once on production after deploy to backfill thumbnails. Confirm the PHP GD extension is enabled on the server (`php -m`). Add to `DEPLOY.md`. See [[gallery-thumbnails-gd]].
- Write `DEPLOY.md`: server reqs PHP 8.2+, MySQL 8, Composer, Node, extensions (including GD); `composer install --no-dev --optimize-autoloader`; `npm ci && npm run build`; production `.env` values; `key:generate`; `migrate --force`; seed only branches and roles; `storage:link`; `gallery:thumbnails`; config/route/view/event cache; HTTPS; queue worker; scheduler cron; backups of DB and uploads; first-login checklist (create super-admin, assign branch-heads, set logo, check schedule, check team flag)
- Write `PRODUCTION-CHECKLIST.md`: pages load on phone and desktop; join form sends email; admin login works; non-admin cannot reach /admin; schedule correct; images load
- **Phase 3 production notes (2026-11-25, see [[join-applications]]):**
  - Set trusted proxies so the join-form throttle (5/min per IP) and login throttle see the real client IP behind the host proxy.
  - Production `CACHE_STORE` must support atomic locks (database, redis or file). The join form uses `Cache::lock`.
  - `APP_URL` must be set correctly. Queued staff emails build admin links from it.
  - A queue worker must run for the staff email and the set-password email.
  - Replace the old Google Form QR if it is still shared offline or on Facebook, with a link or QR to `/join`.
- Full review items (2026-11-25, see [[full-review-2026-11-25]]):
  - HTTPS and proxies: `trustProxies`, `URL::forceHttps` in production, security-headers middleware (HSTS, X-Frame-Options, Referrer-Policy, CSP), `SESSION_SECURE_COOKIE=true`
  - `SESSION_DRIVER=database` creates a row per visitor: use `file` (recommended) or redis. (Old note about `session:prune` is wrong: not a Laravel command.)
  - **WARNING:** copying `.env.example` (APP_ENV=local) to production would run the demo seeder with a known super-admin password. Consider requiring an explicit `--demo` flag on the seeder path.
  - Run the tests and `php artisan migrate:fresh --seed` once on MySQL 8 (tests use SQLite)
  - PHP `upload_max_filesize` must be at least 4M for 4MB uploads
- **Mail testing (2026-11-25):** real email sending tested with Gmail SMTP (smtp.gmail.com:587, App Password) from the owner's personal Gmail. The welcome email arrived.
  - For production, the sender switches to cogdasmaaudio@gmail.com, using an App Password created on that account.
  - Local admin accounts stay as the demo `@cog<branch>.audio` emails.

### Checklist (11 items)
- [ ] APP_ENV=production, APP_DEBUG=false, strong APP_KEY generated
- [ ] MySQL migrated to production; fresh migration with `php artisan migrate --force`
- [ ] HTTPS + forced redirects configured; secure cookies
- [ ] Mail provider configured (.env); test email sent to branch-head
- [ ] Queue worker running (supervisor or host equivalent)
- [ ] Cron job: `* * * * * php artisan schedule:run`
- [ ] Fake seeded data removed; only manually created super-admin remains
- [ ] `php artisan optimize` run; storage/cache permissions correct
- [ ] `php artisan gallery:thumbnails` run once after deploy
- [ ] Security review by owner: roles, branch scoping, file uploads, login rate limiting
- [ ] Phone smoke test: homepage, apply form, login, member dashboard on 360px
  - ~~on 375px~~ (superseded 2026-11-24 by [[second-brief-merged]])
- [x] Runbook: how to deploy, back up, add a new branch (`RUNBOOK.md`, 2026-12-01)

### Working Rules for phases 1–7
- **One phase at a time.** Do not start until the previous phase is marked done.
- **Small commits:** one per task; clear messages (e.g., "Phase 2: add Spatie roles").
- **Plan first:** state the plan in 3–5 bullets and wait for confirmation before large builds.
- **Run before every commit:** `php artisan test` and `./vendor/bin/pint`.
- **Seeders use fake data:** TODO placeholders for real facts (contact, address, photos).
- **Tests for anything touching members, roles, or duties.**
- **Never commit `.env`.** Keep `.env.example` updated.
- **Ask before:** adding packages, changing auth/roles, or deleting anything.
- **New Laravel concepts:** explain briefly the first time (e.g., "this uses Laravel's built-in notification queue").

---

## Obsolete (superseded 2026-11-23)

The original 9-phase roadmap has been replaced by the brief adopted today. See [[new-project-brief-adopted]] for the rationale and main changes.

| # | Phase | Status |
|---|-------|--------|
| 1 | Foundation | (old) |
| 2 | Public homepage | (old) |
| 3 | Auth and roles | (old) |
| 4 | Member features | (old) |
| 5 | Join applications | (old) |
| 6 | Admin dashboard | (old) |
| 7 | Hardening | (old) |
| 8 | Production launch | (old) |
| 9 | Maintenance | (old) |
  