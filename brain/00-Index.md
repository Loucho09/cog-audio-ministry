# 00-Index

Start here. This vault is the second brain for the COG Audio Ministry web app.
Claude Code reads this note first, then only the notes relevant to the task.

## Core notes
- [[Project-Brief]]: identity, brand, branches, contacts, pending content, homepage structure
- [[Roadmap]]: phases and status (7 phases + production launch)
- [[Subagents]]: workflow and agent roles
- [[Backlog]]: parked ideas (in `Tasks/`)
- [[Demo-Accounts]]: demo login emails and password (fixed, do not change)
- [[Glossary]]: plain words for things, statuses and tones (used by `lang/en/terms.php`)

## Decisions
- [[new-project-brief-adopted]]: new brief replaces old 9-phase plan; branches/roles/Filament/packages approved
- [[second-brief-merged]]: second brief merged 2026-11-24 (branch-admin role, DB-managed content, 360px, Inter); "chapters" naming not adopted
- [[phase-order-roles-before-applications]]: why Phase 2 (roles) comes before Phase 3 (applications)
- [[package-filament]]: admin panel framework, approved 2026-11-23
- [[package-spatie-permission]]: roles and permissions, approved 2026-11-23
- [[package-breeze]]: authentication scaffolding, approved 2026-11-23
- [[hero-wordmark-fonts]]: Montserrat 800 for "COG" and Allison for "Audio", hero wordmark only (2026-11-29)
- [[package-pest]]: testing framework, approved 2026-11-23
- [[tailwind-v3-with-breeze]]: Breeze 2.4 needs Tailwind v3; kept v3 while Laravel 13 ships v4 (2026-11-24)
- [[primary-dark-contrast-token]]: `primary-dark` token for white text on filled backgrounds, WCAG AA (2026-11-24)
- [[menu-breakpoint-lg]]: full desktop menu from 1024px, hamburger below (2026-11-24)
- [[footer-tagline]]: approved footer tagline, stored in config (2026-11-24)
- [[branches-table-in-phase-1]]: branches table created in Phase 1 because services need `branch_id` (2026-11-24)
- [[marilag-is-dasma-subdivision]]: Marilag is COG Dasma's subdivision, not a branch; 4 branches (2026-11-25)
- [[timezone-asia-manila]]: `APP_TIMEZONE=Asia/Manila`, no DST (2026-11-24)
- [[image-path-convention]]: `images/` paths are bundled files; other paths are on the public disk (2026-11-24)
- [[logo-and-cover-assets]]: owner-supplied logo and cover; navbar crop approved (2026-11-24)
- [[seeders-first-or-create]]: content seeders use `firstOrCreate` so re-seeding keeps admin edits (2026-11-24)
- [[dark-mode-css-variable-tokens]]: theme colors as CSS variables, `.dark` class, no flash of wrong theme (2026-11-24)
- [[typography-matches-logo]]: ~~Montserrat for all text, Mrs Saint Delafield script accent~~ (obsolete 2026-11-27, see [[homepage-console-brand]]) (2026-11-24)
- [[stage-palette]]: ~~stage blue and red theme tokens~~ (obsolete 2026-11-27, see [[homepage-console-brand]]) (2026-11-24)
- [[homepage-console-brand]]: console brand for the homepage: Schibsted Grotesk, JetBrains Mono, blue LED accents, `#F8FAFC` light background (2026-11-27)
- [[motion-and-3d-packages]]: gsap, lenis and three added for the homepage; Tabler icons copied inline (2026-11-27)
- [[section-backdrops]]: subtle CSS gradient backdrops per homepage section, no blur (2026-11-24; update 2026-11-27: not used on the homepage)
- [[hero-theme-verse]]: Psalm 66:8 verse in the hero, stored in config (2026-11-24; update 2026-11-27: still shown in the redesigned hero, under the tagline)
- [[filament-resources-phase-2]]: Filament content resources moved from Phase 1 to Phase 2 (2026-11-24)
- [[churches-list-in-config]]: church list in config until the branches table is used in Phase 2 (2026-11-24)
- [[owner-wording-our-churches]]: visitor copy says "our churches", not "satellite"; church logo only in churches section (2026-11-24)
- [[card-style-and-section-rhythm]]: card background opposite its section; strict section alternation (2026-11-24; update 2026-11-27: radius and shadow replaced by the console brand)
- [[service-date-window]]: two nullable dates (`starts_on`, `ends_on`) per service for season pauses (2026-11-24)
- [[desktop-container-and-splits]]: one `max-w-7xl` container and lg two-column splits on the homepage (2026-11-24)
- [[join-form-link]]: homepage Join Us opens the Google Join Form as an interim link until Phase 3 (2026-11-24)
- [[super-admin-via-artisan-command]]: real super-admin created by `ministry:create-super-admin`; seeders make fake demo admins only (2026-11-24)
- [[admin-user-management]]: super-admin creates accounts by hand (set-password email, no typed password); branch-head edits own-branch name and email only (2026-11-25)
- [[temp-password-and-demo-emails]]: temporary passwords with forced change, 10-character password rule, branch-style demo emails (2026-11-25)
- [[full-review-2026-11-25]]: owner decisions from the Phase 1-2 full review (3-day invite link, gallery/team approval, super-admin rescue path, member-only self-delete) (2026-11-25)
- [[login-and-dashboard-decisions]]: split-photo login and all-branch services on the dashboard (2026-11-25)
- [[join-application-rules]]: no rejection email, duplicates blocked, no age minimum (2026-11-25)
- [[join-form-fields-trimmed]]: interests, experience and availability removed from the join form to keep it short (2026-11-25)
- [[filament-widget-styling]]: Filament widgets use Filament components only; custom theme later, owner approval first (2026-11-25)
- [[loading-states-approach]]: hand-built loading UI, View Transitions, reveal fallback, submit buttons disabled on next tick (2026-11-25)
- [[faq-removed]]: owner removed FAQ fully (resource, model, policy, seeder, factory, component, tests); drop migration (2026-11-25)
- [[what-we-do-removed]]: ~~owner removed the What We Do homepage section~~ (superseded 2026-11-27: restored in [[homepage-redesign]]) (2026-11-25)
- [[gallery-upload-fix]]: gallery upload limits, storage symlink, return to list after save/delete; branch `fix/gallery-upload`, not merged (2026-11-25)
- [[gallery-thumbnails-gd]]: gallery WebP thumbnails with PHP GD, no new package, width in filename (no schema change); backfill on deploy (2026-11-25)
- [[admins-equal-per-branch]]: branch-head and branch-admin equal powers, own branch only; branch-admins manage services (2026-11-25)
- [[admin-return-to-list]]: admin Save returns to the list; Create Event opens the event page (2026-11-26)
- [[admin-review-2026-11-26]]: full admin review fixes (2026-11-26)
- [[remove-branch-head-decision]]: branch-head role removed; 1 branch-admin per branch, 2 for Dasma (2026-11-26)
- [[duty-guest-assign-decision]]: typed guest names on duty assignments, auto-confirmed (2026-11-26)
- [[reminder-delivery-at-most-once]]: duty reminders are claimed then sent; released if enqueue fails, skipped if stale (2026-11-26)
- [[duty-availability-decision]]: AM/PM availability blocks with 15:00 cutoff; open-offer swaps and self-approval rule (2026-11-26)
- [[admins-manage-not-serve]]: admins only manage; cannot be assigned, claim swaps, or mark availability (2026-11-26)
- [[3d-on-tablets-and-phones]]: live 3D desk on tablets (768px+) and capable phones, behind a capability check; supersedes desktop-only 3D (2026-11-28)
- [[dark-palette-navy]]: dark mode switches to navy #0B1120, headings #E2E8F0 (2026-11-29)
- [[self-hosted-fonts]]: fonts served from `public/fonts/ministry`, Bunny removed, preloads in the public layout (2026-11-29)
- [[homepage-full-improvement-decisions]]: 3D desk stays off, branch labels, join recipients, role/experience back in the join form, hero console colour exception, Lighthouse both ways (2026-11-29)
- [[console-hero-color-exception]]: controllable console may use amber and red, no green; hero console only; scroll chapters removed (2026-11-29)
- [[e2e-python-playwright]]: browser tests in `tests/e2e/*.py` with Python Playwright; no new package (2026-11-30)
- [[symfony-security-patch-2026-11-30]]: Symfony 8.1.12+ security patch via `composer update -W`, composer audit clean (2026-11-30)
- [[apply-sheet-teleport]]: Apply sheet rendered with `x-teleport="body"`; `content-visibility` containment traps fixed-position modals inside sections; never put a modal in a section (2026-11-30)
- [[apply-flow-owner-choices-2026-11-30]]: owner choices for the Apply flow (email required, branch in step 2, roles JSON, modal on desktop) and brand exceptions (2026-11-30)
- [[package-php-qrcode]]: chillerlan/php-qrcode for server-side SVG QR labels (2026-11-30)
- [[auth-dashboard-redirect]]: signed-in users go to their dashboard (one `HomeRedirect` place), admin "View site as visitor" preview; branch `auth-dashboard-redirect`, merged to main 2026-12-01 (2026-12-01)
- [[simple-ux-principles]]: Simple UX rules for non-tech users, incl. brand-only status tones (2026-12-01)
- [[tailwind-literal-class-names]]: write Tailwind class names in full, never by string concatenation; purged classes caused grey pills (2026-12-01)
- [[pin-one-per-scope]]: one pin per branch plus one all-branches pin, `pinned_at`, row lock in `AnnouncementPins` (2026-12-03)
- [[pin-live-only]]: only live announcements can be pinned; expired pins stay flagged but hidden (2026-12-03)
- [[pin-visibility]]: all-branches pin first, then own branch; members cannot close pins (2026-12-03)
- [[confirmed-pill-primary]]: "Confirmed" pill uses primary, not green (2026-12-03)
- [[english-default-copy]]: all copy in English by default, no Tagalog in lang/en; Tagalog later via account settings (2026-12-03)
- [[got-it-uses-notifications]]: "Got it" marks the unread `AnnouncementPosted` notification read; no read table (2026-12-03)
- [[admin-overview-pinned-card]]: admin home stays Blade with a small Pinned card; redesign in prompt 2 (2026-12-03)
- [[member-home-todo-count]]: to-do count counts needs-you items only; announcements under Other announcements (2026-12-03)
- [[member-home-i-cant-opens-reply]]: "I can't" opens the reply panel; "Return" goes to the scan page (2026-12-03)
- [[member-home-blue-card-button-token]]: blue to-do card uses the `button` token for contrast in dark mode (2026-12-03)
- [[member-home-layout]]: phone bottom menu, tablet rail, PC sidebar from the same partials; opt-in `wide` and `bell` props (2026-12-03)

## Features
- [[apply-flow-v2]]: 3-step Apply sheet, success screen, phone bottom sheet and desktop modal, local draft, roles JSON migration (Phase 3 follow-up, done on `homepage-hero-redesign` 2026-11-30, not merged)
- [[join-modal-fix-and-audit]]: Apply sheet fix below 1024px (content-visibility containment), PH phone validation, full-site audit; done, pushed 2026-11-30 with owner approval (Lighthouse mobile perf below 90, see the Phase 7 item in [[Backlog]]); decisions b-i still open in [[Backlog]]
- [[homepage-full-improvement]]: live/next service, 3-step join form, schedule with .ics, header scroll-spy, hero and console fixes, palette tokens (Phase 1 follow-up, done pending owner check and push 2026-11-29; branch `homepage-hero-redesign`; tasks in [[homepage-full-improvement-tasks]])
- [[hero-controllable-console]]: playable 16-channel mixing desk hero with Web Audio "Amazing Grace", scenes, EQ, challenge (Phase 1 follow-up, done pending push 2026-11-29; replaces [[hero-css-console]] and [[hero-console-story]])
- ~~[[hero-css-console]]~~ (obsolete 2026-11-29): CSS mixing console as the hero visual on all sizes, 3D desk off, desktop SCENE story (Phase 1 follow-up, done pending owner sign-off 2026-11-29; tasks in [[hero-css-console-tasks]])
- [[hero-master-fix]]: hero bug fixes, 100svh per breakpoint, light/dark palette site-wide (Phase 1 follow-up, in progress 2026-11-29; tasks in [[hero-master-fix-tasks]]; absorbs mobile-pass slice 3)
- [[homepage-redesign]]: "console at night, but clean" homepage: 3D dLive-style hero, CH 01 to CH 07 sections, GSAP/Lenis motion (Phase 1 rework, done 2026-11-27, owner browser check pending)
- [[public-layout]]: navbar, footer, theme tokens, placeholder home page (Phase 1, done)
- [[homepage-sections]]: ~~homepage sections as Blade components~~ (superseded 2026-11-27 by [[homepage-redesign]]) (Phase 1; tasks in [[homepage-sections-tasks]])
- [[dark-mode]]: light/dark theme toggle on public pages (Phase 1, done pending owner check; added 2026-11-24)
- [[homepage-hooks]]: impact strip, "One sound, many churches", stay updated, ~~FAQ hidden from homepage~~ (obsolete: FAQ removed, see [[faq-removed]]) (Phase 1, done, owner browser check pending; tasks in [[homepage-hooks-tasks]])
- [[homepage-theme-polish]]: ~~stage lighting, section rhythm, card consistency on `/`~~ (superseded 2026-11-27 by [[homepage-redesign]]) (Phase 1; 2026-11-24)
- [[services-section-v2]]: shorter Services section, spotlight, date window, calendar and directions (Phase 1 polish, in progress; tasks in [[services-section-v2-tasks]])
- [[member-accounts-roles]]: branches on users, roles, route throttles, policies, branch scoping, themed auth (Phase 2, in progress: 2a done and merged 2026-11-25; 2b in progress; tasks in [[member-accounts-roles-tasks]])
- [[temp-password]]: temporary passwords and forced password change, add-on to Phase 2 (done 2026-11-25, merge pending owner OK; tasks in [[temp-password-tasks]])
- [[login-dashboard-polish]]: split-photo login and member dashboard with all-branch services (Phase 2 add-on, in progress, branch `feature/login-dashboard-polish`; tasks in [[login-dashboard-polish-tasks]])
- [[dashboards]]: member dashboard and admin widgets (Phase 2 add-on, done, merged to main 2026-11-25; slice 5 built in Phase 3; replaces the missing slice 2 of [[login-dashboard-polish]]; tasks in [[dashboards-tasks]])
- [[admin-resources-polish]]: Team, Services, Gallery, Branches Filament resources restyled like Users; add-on before Phase 3 (done, merged to main 2026-11-25)
- [[join-applications]]: public join form, branch review, approval creates member account (Phase 3, planned, spec written 2026-11-25; tasks in [[join-applications-tasks]])
- [[duty-roster]]: events, duty roles, slots, assignments, accept/decline (Phase 4 v1, merged to main 2026-11-26; tasks in [[duty-roster-tasks]])
- [[duty-guest-assign]]: assign a typed guest name to a duty, auto-confirmed (Phase 4, done, merged; tasks in [[duty-guest-assign-tasks]])
- [[duty-availability]]: members mark unavailable dates and AM/PM blocks; assign respects it (Phase 4 v2a, done, merged 2026-11-26; tasks in [[duty-availability-tasks]])
- [[duty-swaps]]: open offer, claim, admin approve or reject; Roster → Swaps (Phase 4 v2b, done, merged 2026-11-26; tasks in [[duty-swaps-tasks]])
- [[admin-dashboard]]: role-based `/dashboard`, admin view for branch running (Phase 4 follow-up, done and merged 2026-11-26; tasks in [[admin-dashboard-tasks]])
- [[duty-notifications]]: bell + queued email for assignments and swaps, reminders (Phase 5 v1, done 2026-11-26; tasks in [[duty-notifications-tasks]])
- [[announcements]]: admin posts to members (bell, dashboard card, optional email, pin, expiry, schedule, public homepage notices CH 03B) (Phase 5 v2, done 2026-11-29; branch `feature/announcements`; tasks in [[announcements-tasks]])
- [[dashboard-ux-polish]]: member and admin dashboard UX polish from a UI audit (Phase 5, done 2026-11-26)
- [[remove-branch-head]]: remove branch-head role, admin limit per branch (Phase 4, done, merged; tasks in [[remove-branch-head-tasks]])
- [[loading-states]]: progress bar, view transitions, image skeletons, submit guard, admin skeletons, scroll reveal (UI polish add-on before Phase 3, done and merged 2026-11-25; tasks in [[loading-states-tasks]])
- [[equipment-qr-loans]]: QR labels on audio gear, scan with phone to borrow and return, Filament admin, label sheet (Phase 6 v1, done 2026-11-30 on `feature/equipment-qr-loans`, not merged; tasks in [[equipment-qr-loans-tasks]])
- [[simple-ux]]: Simple UX for non-tech users, umbrella for phases 1-7 (cross-cutting, runs before reports; Phase 1 built 2026-12-01 on `feature/simple-ux-kit`, not merged)
- [[simple-ux-kit]]: Simple UX Phase 1: status pill, action card, step tracker, `terms.php`, `/dev/kit` (built 2026-12-01 on `feature/simple-ux-kit`, not merged; owner check pending; tasks in [[simple-ux-kit-tasks]])
- [[simple-ux-gaps]]: Simple UX gap fixes after the 2026-12-02 audit (branch `feature/simple-ux-gaps`, not merged). Report: [[overnight-2026-12-02]]
- [[member-dashboard-b]]: member dashboard "simple big cards" on phone, tablet and PC, plus pinned announcements (Phase 7 post-launch UX, done on `feature/member-dashboard-b` 2026-12-03, not merged; tasks in [[member-dashboard-b-tasks]])

## Folders
- `Features/`: one spec per feature (template in `CLAUDE.md`)
- `Decisions/`: why we chose things (one note per decision)
- `Tasks/`: task slices per feature, plus the Backlog

## Rules
- Use [[wikilinks]].
- Never delete notes; mark them obsolete.
