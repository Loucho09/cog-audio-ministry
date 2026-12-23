# Backlog

Related: [[00-Index]], [[Roadmap]], [[second-brief-merged]]

Parked ideas. Add them here instead of starting them mid-feature.

## Your song (added 2026-12-21; see [[virtual-basic-training]] V2)
- Only Main is audible in the simulator; the 4 monitor buses and sends are not audible.
- Feedback is a steady sine, not a growing squeal.
- Song level: about -18 dB below file level (safety master 0.12). Owner may want it louder.
- File input `accept="audio/*"` hides .m4a/.mp4 in some desktop pickers. The PHP test asserts the exact text; change both together.
- A too-long file keeps Play enabled.
- No pan or stereo.
- Not verified yet: iOS Safari routing, by-ear quality, screen reader, the try/catch error path, light and dark mode.

## Virtual basic training (added 2026-12-21; see [[virtual-basic-training]], [[virtual-basic-training-tasks]])
- Every lesson card shows "CH 01" (bug).
- New-member scores panel shows 11 "No score yet" rows (empty state; collapse it).
- EQ graph handles are not keyboard-reachable.
- Training tabs lack roving tabindex.
- v2 scope: [[training-v1-v2-split]]. Lighting is v2 (settled 2026-12-21).
- Dead-code cleanup (added 2026-12-21; delete needs owner OK): `resources/views/training/show.blade.php`, `training/lessons/*.blade.php`, `training/partials/audio-controls.blade.php`; `resources/js/training/index.js` and its import block in `resources/js/app.js` (~line 95); the view branch of `TrainingController::show`; old lang keys `lessons.*.sim_title/sim_note/notch/ring/found/searching/targets` and probably `lessons.*.steps/quiz` in `lang/en/training.php`.
- Old `lessons.*.quiz` blocks in `lang/en/training.php` still hold the answers. Dead since 5b; delete in the dead-code cleanup above (v2 slice 1, 2026-12-21).
- ~~Lesson quiz guessing is cheap (3 questions x 3 options). Attempt cooldown needed before certificates (v2 slice 4; see [[virtual-basic-training]]).~~ **Done 2026-12-21** (slice 4 cooldown).
- Certificates: a quiz submit that hits the cooldown lock timeout shows the member a 500; add a friendly "try again" message (added 2026-12-21; see [[virtual-basic-training]] V2 slice 4).
- Certificates: reinstate a revoked certificate. Today `user_id` unique blocks re-issue, so revoke is permanent; add a reinstate action only if the owner asks (added 2026-12-21; see [[training-v1-v2-split]]).
- `config/training.php` (~line 309) comment on `mute` still says "Every channel starts muted". Fix the comment (added 2026-12-21; see [[virtual-basic-training]]).
- Admin-uploaded approved practice songs for the free-play mixer (added 2026-12-21; needs storage; member files stay never uploaded; see [[virtual-basic-training]] V2).
- Orientation content editor in Filament (added 2026-12-21; orientation stays in code until built; see [[training-v1-v2-split]]).
- Unpublished lessons keep their numbers (numbering follows position), so the hub can show a gap in numbers. Decide if numbers should renumber (added 2026-12-21; see [[virtual-basic-training]]).
- `UserResource::getEloquentQuery` still has its own branch `where`; `User` now has the central `visibleTo` scope (v2 slice 3). Switch UserResource to it next time it changes (added 2026-12-21).
- Training progress: no export yet (privacy: own branch only). Decide with the owner before adding one (added 2026-12-21).

## Needs owner: Android app (added 2026-12-12)
- [ ] Sign up for the Google limited distribution account, then register `online.cogaudioministry.app` with the signing key (see [[android-developer-verification]]).
- [ ] Test the app redirect on a phone: open the app signed out, tap the logo, expect login (see [[android-app]]).

## Needs owner: iPhone app (added 2026-12-12)
- [ ] Push `feature/iphone-app` so the GitHub Mac runner builds the proof (see [[iphone-app]], [[iphone-build-on-github-mac]]).
- [ ] Join the Apple Developer Program ($99 a year) before slice 4 (see [[iphone-app]]).
- [ ] Count iPhone members (see [[iphone-app]])
- [ ] Check the Tagalog in `lang/tl/get_app.php` and `lang/tl/alarm.php` (see [[iphone-app]])
- [ ] Decide if `/app` should be shared in the members' group chat now (the Android download already works there) (see [[iphone-app]]).
- [ ] Check the Tagalog in `ios/COGAudio/fil.lproj/Localizable.strings` (see [[iphone-app]]).
- [ ] Delete `ios/COGAudio/AlarmProof.swift` (empty leftover; agent delete blocked) (see [[iphone-app]]).
- [ ] Later: Snooze on iPhone (slice 3 has Stop only) (see [[iphone-app]]).

## Service spots follow-ups (added 2026-12-11; see [[service-spots]])
- a. Weeks that already have events do not show the service list. Events already on the calendar with 0 spots must be fixed one by one in Admin > Events.
- b. A role added in the Spots sheet appears in the Add event sheet only after a page reload.

## Parked from security audit run-8 (2026-12-11; see [[security-audit-run-8-2026-12-11]])
- Owner choice: an all-branches pinned post shows branch admins a "Seen by X of Y" total for every branch (numbers only, no names). Limit it to their own branch?

## Parked from security audit run-7 (2026-12-10; see [[security-audit-run-7-2026-12-10]])
- Flaky test: `tests/Feature/RecoveryEmail/SecureAccountFlowTest.php:233` calls `security()`, a helper defined only in `tests/Feature/RecoveryEmail/AccountSecurityTest.php:18`. It fails when that file is not loaded first (and when run alone). Move the helper to `tests/Pest.php` or define it locally.
- Hardening (not findings): publish `config/dompdf.php` with a narrow chroot (fonts dir) and `enable_javascript` false. Defaults are chroot = base_path (includes `.env`) and JS on.
- Roster route binding through `visibleTo()`, so foreign ids get 404 not 403 (DELETE seats/events, assign and guest `exists` rules).
- Clear `cog-roster-selection:*` localStorage on logout.
- Clear the `recovery-grace:{id}` cache key on recovery verify or role change.
- `NewPasswordController` sets `email_verified_at` even for reset links sent to the recovery inbox (harmless while MustVerifyEmail is off).
- Key the password-reset limiter on the resolved user id.
- Daily per-account cap on recovery verification mail.
- The Filament event form and the roster path disagree on the kind/service rule.

## Needs owner: roster export (2026-12-10; see [[roster-export]])
- Run `composer require barryvdh/laravel-dompdf` (PDF download; code is ready).
- Run `php artisan migrate` (adds `events.preacher`).
- Confirm the Main/Mid slot rule (Sunday with exactly two service-linked events).
- Delete unused `resources/views/roster/partials/add-event-tile.blade.php`.
- Later: show preacher on member duty cards.
- Ministry look role column colour `#F8FAFC` was chosen by the agent; confirm.

- Remove unused --color-hw-* tokens from app.css (left after console hero rebuild, 2026-11-29)
- Hero console MUTE/SOLO keys under 32px tap target; consider one larger toggle per strip on phones (2026-11-29; see [[hero-controllable-console]])
- Decide what to do with the stray nested `COG_AUDIO/` Obsidian vault folder in the project root (Welcome.md, create a link.md); owner to confirm
- Revisit Spatie teams feature before Phase 2 if owner wants it (current plan: `branch_id` + Policies + query scopes, no teams)
- Tests depend on nothing built now (`withoutVite`); consider a CI workflow later (added 2026-11-24)
- ~~Self-host the Inter font for the Phase 7 Lighthouse pass (added 2026-11-24; see [[Roadmap]])~~ superseded 2026-11-24
- Self-host Montserrat and Mrs Saint Delafield for the Phase 7 Lighthouse pass (added 2026-11-24; see [[typography-matches-logo]])
- The Filament Service resource must validate the unique (branch, day, time) slot with a friendly error (added 2026-11-24; see [[homepage-sections]])
- Branch-scoped visibility rules for nullable `branch_id` on `gallery_images` and `team_members` (global vs branch) to be defined in Phase 2 (added 2026-11-24; see [[homepage-sections]])
- Fix commit trailers on 43f4b05, c113b54 and 377c0f1 (they say Haiku instead of Opus) before opening the PR (added 2026-11-24; see [[homepage-sections]])
- Optional grace window so a service stays visible briefly after its start time (added 2026-11-24; see [[homepage-sections]])
- **NEXT (owner request 2026-11-24):** UI/UX polish pass on all homepage sections. First a read-only audit (360px and desktop, light and dark: spacing, type, contrast, touch targets, consistency, focus, motion). Owner picks fixes, then a "homepage polish" slice. Waiting for owner answers: what bothers them now, and whether to keep the current look or allow bolder changes. See [[homepage-sections]].
- Contact section shows only heading and intro if email, Facebook, Messenger and address are all empty; consider a "coming soon" fallback (added 2026-11-24; see [[homepage-sections]]) — **Done 2026-11-24:** contact section now shows "Contact details are coming soon."
- ~~FAQ panels use `role="region"`; drop it if FAQs grow beyond about 6 (WAI-ARIA guidance)~~ (obsolete: FAQ removed, see [[faq-removed]]) (added 2026-11-24; see [[homepage-sections]])
- List tabs (Services/Team/Gallery) run one count() per tab per request; combine into one grouped query if admin feels slow (added 2026-11-25; see [[admin-resources-polish]])
- Thanks page `noindex`: public-layout has no head slot or `@stack`; add one (Phase 7 SEO pass) (added 2026-11-25; see [[join-applications]])
- Phase 7: consider a `sandbox` attribute on the map iframe as part of the CSP and privacy review (added 2026-11-24; see [[homepage-sections]])
- The Join Us button focus ring is overridden with `!ring-surface`; a cleaner fix is an "on-dark" variant in the button component (added 2026-11-24; see [[homepage-sections]])
- Owner browser check of homepage at 360px and desktop, light and dark, once MySQL runs: lightbox above navbar (open, close, Esc, arrows, Tab), backdrop strength, verse readability on mobile over the photo (added 2026-11-24; see [[homepage-sections]], [[hero-theme-verse]], [[section-backdrops]])
- Vignette ellipse stretches on tall mobile sections; consider `farthest-corner` if it looks odd (added 2026-11-24; see [[section-backdrops]])
- Backdrop fade seam colours assume default section order; check if team is hidden (FAQ removed, see [[faq-removed]]) (added 2026-11-24; see [[section-backdrops]])
- Public updates or news feed on the homepage (Phase 5; owner idea 2026-11-24; see [[homepage-hooks]], [[Roadmap]])
- Testimonies section (owner idea 2026-11-24; see [[homepage-hooks]])
- Sticky join CTA on mobile (owner idea 2026-11-24; see [[homepage-hooks]])
- "No experience needed" steps on the join section (owner declined for now, 2026-11-24; see [[homepage-hooks]])
- Gallery: with exactly 4 non-featured photos the md grid shows a lone tile; check the layout (added 2026-11-24; see [[homepage-sections]])
- ~~Gallery: responsive `srcset` or thumbnails for gallery images (added 2026-11-24; see [[homepage-sections]])~~ — **Done 2026-11-25:** GD thumbnails at 800 and 1600px, srcset in the grid (see [[gallery-thumbnails-gd]]). Backfill on production: `php artisan gallery:thumbnails`.
- Replace the temporary local `cog_audio` MySQL password before any shared/production use; production gets its own credentials (added 2026-11-24)
- Single cancelled service dates (one-off exceptions) for the homepage services list; v2 uses only a date window (added 2026-11-24; see [[services-section-v2]], [[service-date-window]])
- Validate `ends_on >= starts_on` in the Phase 2 Filament Service resource (added 2026-11-24; see [[services-section-v2]])
- Maybe merge same-weekday rows (two Wednesday rows) in the weekly list; ask owner first (added 2026-11-24; see [[services-section-v2]])
- Windows dev note: "rename(): Access is denied" on compiled views; run `php artisan view:clear` (added 2026-11-24)
- Consider gitignoring `.playwright-mcp/` (added 2026-11-24)
- TODO: confirm service duration for calendar (90 min default) (added 2026-11-24; see [[services-section-v2]])
- Supply a larger cover photo (about 2560px wide): the 1600px source looks soft on 1920px+ screens (added 2026-11-24; see [[desktop-container-and-splits]]). Same issue as audit item 8 below.
- ~~Services spotlight and upcoming list column heights are not matched on `lg` (added 2026-11-24; see [[desktop-container-and-splits]])~~ — **Done 2026-11-24:** cards stretch to equal height on `lg` (polish pass)
- Contact with address filled: map may be narrow (about 330px) on `lg`; check when the address is added (added 2026-11-24; see [[desktop-container-and-splits]])
- Cosmetic re-indent in `resources/views/components/home/contact.blade.php` (added 2026-11-24; see [[desktop-container-and-splits]])
- Refactor: shared ServiceIcs helper for "last service date" so `ServiceSchedule::note()` and `ServiceIcs::firstStart` do not drift (reviewer suggestion, 2026-11-24; see [[services-section-v2]])
- Windows dev: "rename(): Access is denied" and 30s timeouts come from compiled view cache locking (first load after `view:clear` takes about 21s). Consider excluding `storage/framework/views` from Windows Defender (added 2026-11-24; see [[services-section-v2]])
- ~~Tap targets under 24px (church Facebook links 92x20, Add to calendar 115x20). Fix in Phase 7 accessibility pass. Found 2026-11-24 Playwright check (see [[Roadmap]]).~~ — **Done 2026-11-25** (branch `fix/mobile-polish`): 44px tap targets on church Facebook links, Add to calendar, Get directions and the Join-the-team link (see [[homepage-theme-polish]] slice J).
- The set-password link expires in 60 minutes, which is short for new members. Consider a longer lifetime for new accounts (added 2026-11-25; see [[admin-user-management]], [[member-accounts-roles-tasks]]).
- The branch-head user list shows other admins in the branch with no Edit button, which may confuse them (added 2026-11-25; see [[admin-user-management]]).
- ~~Deleting a user leaves sessions and password_reset_tokens rows behind. Phase 4 must decide cascade or restrict for duty_assignments → users before deleting users is safe (added 2026-11-25; see [[admin-user-management]], [[Roadmap]]).~~ **Settled 2026-11-25:** restrict, with a friendly delete refusal (see [[duty-roster]]).
- Duty roster parked items (added 2026-11-25; see [[duty-roster]]):
  - Duty history page
  - Calendar view
  - Auto-fill / rotation suggestions
  - TODO owner: real duty role names and counts
  - Future-start rule on event edit (editing an upcoming event's start into the past locks it)
  - Strengthen the DutyRole bulk-delete test (FK enforcement)
  - Extract shared `roleQuery` / `isSuperAdmin` helpers in Filament resources
  - Generator duplicate-check inside the transaction
  - Hide declined rows or style them on the dashboard
- Guest names: optional index on (branch_id, guest_name) if guest rows grow (added 2026-11-26; see [[duty-guest-assign]])
- Guest names must be escaped if ever used in emails (Phase 5) (added 2026-11-26; see [[duty-guest-assign]])
- Test gaps (added 2026-11-25; see [[member-accounts-roles-tasks]]): no direct-call test for the resend action's 403 by a non-super-admin; the bulk-delete test does not exercise the last-super-admin guard on its own.
- Super-admin can set a temporary password on another super-admin (Gate::before); acceptable, documented. (added 2026-11-25; see [[temp-password]])
- Decide on the verify-email routes: the app does not implement `MustVerifyEmail`, so the routes and the `verified` middleware are dead code. Implement the interface or remove them. (added 2026-11-25; see [[full-review-2026-11-25]])
- Optional DB-level constraint so only one branch has `is_main = true` on `branches`. (added 2026-11-25; see [[full-review-2026-11-25]])
- Optional restore and forceDelete policy methods if soft deletes are added. (added 2026-11-25; see [[full-review-2026-11-25]])
- The homepage queries services twice (minor). (added 2026-11-25; see [[full-review-2026-11-25]])
- Users list: branch-heads and branch-admins see names and emails of other admin-role accounts in their branch but cannot open them. Decide whether admins should be hidden from non-super-admins. (added 2026-11-25; reviewer; see [[login-dashboard-polish]], `app/Filament/Resources/Users/UserResource.php` `getEloquentQuery`)
- Super-admin changing a user's email does not reset `email_verified_at`. Decide reset or accept. (added 2026-11-25; reviewer; see [[login-dashboard-polish]], `app/Filament/Resources/Users/Pages/EditUser.php`)
- Duplication cleanup (added 2026-11-25; reviewer; see [[login-dashboard-polish]]): the login page still has its own copy of the eye toggle (could use `<x-password-input>` with caps-lock support); UserResource status colour and icon match blocks are duplicated (move to a helper next to `statusOf`); move `ROLE_COLORS` to the top of the class.
- `SiteSetupChecklist` does not consider `ministry.show_team`: a featured team member counts as done even when the Meet the Team section is hidden (added 2026-11-25; see [[dashboards]])
- Optional query-count test for the member dashboard (guards the N+1 fix) (added 2026-11-25; see [[dashboards]])
- ~~The set-password page for newly approved members says "Reset password". "Set your password" would be clearer. This is the Phase 2 page (added 2026-11-25; see [[join-applications]], [[member-accounts-roles]]).~~ — **Done 2026-11-25**, commit f623b4f (friendlier set-password page for new members).
- Once the site has a live domain, generate a new QR code pointing to https://<domain>/join to replace the old Google Form QR (added 2026-11-25; see [[join-applications]], [[join-form-link]]).
- Staff notification ignores account status: if a deactivate/active flag is added to users, filter recipients in `NotifyStaffOfJoinApplication` (added 2026-11-25; see [[join-applications]])
- Dashboard slice 5 (pending applications widget) belongs to Phase 3; tracked in [[join-applications-tasks]] (added 2026-11-25; see [[dashboards]])
- JS behaviour (submit guard, progress bar filter, reveal fallback) has no automated JS or browser tests. Consider a Playwright smoke suite (added 2026-11-25; see [[loading-states]], [[loading-states-approach]])
- Owner to review the loading wording: "Confirming…" (new) and "Signing in…" (was "Logging in…") (added 2026-11-25; see [[loading-states]])
- Nav "Log out" text is still hardcoded English, not translated with `__()` (added 2026-11-25; see [[loading-states]])
- PRODUCTION (Phase 7 checklist): PHP `upload_max_filesize` at least 8M, `post_max_size` at least 10M; run `php artisan storage:link` (added 2026-11-25; see [[gallery-upload-fix]])
- Homepage audit 2026-11-25 (impeccable, 360-2760px, light and dark; score 14/20). Items 1-6 fixed. Items 7-9 parked below. Report in `.impeccable/audit/` (not committed; owner to decide commit vs `.gitignore`). See [[homepage-theme-polish]] slice H.
  - ~~7. Same eyebrow + h2 pattern on every section, gradient text, and glows make the page feel templated. Vary section headers; cut gradient text.~~ **Done 2026-11-25** (owner chose "Balanced"): eyebrows that only repeated the heading removed; "Our impact" and "Our churches" kept; impact numbers solid text-primary-dark; dark hover glows neutral. See [[homepage-theme-polish]] slice K. (added 2026-11-25)
  - ~~8. Cover photo looks soft above about 2300px wide; max source is 1600w. Supply a 2560px+ source (see the cover photo item above).~~ **Done 2026-11-25:** hero frame capped at 2000px (side fade from 1981px). Content TODO still open: owner to supply a larger original cover photo so the cap can widen. See [[homepage-theme-polish]] slice K. (added 2026-11-25)
  - ~~9. Global reduced-motion rule sets animation durations to 0.01ms. Replace with a targeted `motion-reduce` pass.~~ **Done 2026-11-25:** colour and opacity transitions survive reduced motion; transforms snap. See [[homepage-theme-polish]] slice K. (added 2026-11-25; see [[loading-states]])
- Homepage gallery and team mix all branches (max 12 photos); a branch can push out others. Owner: decide later (keep shared, main-only, or per-branch pages). Found in full admin review 2026-11-26. (added 2026-11-26)
- Deleting an event silently removes its duty assignments; tell assigned members (Phase 5 notifications). (added 2026-11-26)
- Join application from an email that already has an account: offer Reject from the failed-approve message. (added 2026-11-26)
- Admin list/calendar of member availability (from [[duty-availability]]) (added 2026-11-26)
- Recurring availability (e.g. every first Sunday) (added 2026-11-26; see [[duty-availability]])
- Notify admins when a member marks unavailable (Phase 5) (added 2026-11-26; see [[duty-availability]])
- Cross-branch swaps (super-admin approval) (added 2026-11-26; see [[duty-swaps]])
- Swap history page (added 2026-11-26; see [[duty-swaps]])
- Withdraw a claim (claimed → open) (added 2026-11-26; see [[duty-swaps]])
- Keep swap history when an assignment/event is deleted (nullable FK or soft delete) (added 2026-11-26; see [[duty-swaps]])
- Clean up expired swap_requested duties (scheduler); Phase 5 could do this with reminders (added 2026-11-26; see [[duty-swaps]])
- Notify on swap offered/claimed/approved/rejected (Phase 5) (added 2026-11-26; see [[duty-swaps]])
- Assignment notification (Phase 5 slice 1): email + in-app when a member is assigned; shows role, event name, date/time, place (branch address, else branch name), satellite branch; guests get none; bell + unread count + mark read on member dashboard. Owner chose email + in-app 2026-11-26. (added 2026-11-26; see [[admin-dashboard]], [[duty-roster]])
- Phase 5 v2: announcements (branch-admin posts, dashboard, optional email blast) (owner decision 2026-11-26; see [[duty-notifications]])
- Announcements: optional retry/resume for a failed chunk (currently at-most-once, logged) (added 2026-11-29; see [[announcements]])
- Composite index (branch_id, publish_at) on announcements if the table grows (added 2026-11-29; see [[announcements]])
- Per-type email preferences (added 2026-11-26; see [[duty-notifications]])
- If a user active/suspended flag is added later, exclude inactive users from notifications (added 2026-11-26; see [[duty-notifications]])
- Duty-assign and swap emails: consider a digest if admins assign many duties at once (added 2026-11-26; see [[duty-notifications]])
- Console warning "ViewTransition opt-in disabled" on `/dashboard`. Pre-existing, not from the admin dashboard. (added 2026-11-26; see [[loading-states]], [[admin-dashboard]])
- Bell: middle-click / open-in-new-tab not possible because items are POST forms (reviewer note 2026-11-26; see [[duty-notifications]])
- Admin "Declined duties to refill" tile links to the events list; a filtered assignments view would be better (added 2026-11-26; see [[dashboard-ux-polish]])
- Optional cleanup command to remove legacy duty rows held by admins (hidden now, see [[admins-manage-not-serve]]). Owner to decide. (added 2026-11-26; see [[admin-dashboard]])
- Homepage redesign follow-ups (added 2026-11-27; see [[homepage-redesign]]):
  - Unused components `home/marquee`, `home/impact`, `home/stay-updated` plus their tests and CSS. Delete after owner OK (never delete without OK).
  - three.js chunk is about 753 kB. Trim it (see [[motion-and-3d-packages]]).
  - Draco and KTX2 GLB support (needs decoders in `public/vendor/three/`).
  - Restyle login and dashboard fully to the new brand. Currently fonts only (see [[homepage-console-brand]]).
  - Mobile home chunk has about 56 kB unused. Check and trim.
  - Confirm the service length for the LIVE window (default 90 minutes; see [[homepage-redesign]]).
  - Real GPU desktop check and phone check of the 3D hero and the motion layer (owner).
  - Confirm `accent` token state app-wide (see [[homepage-console-brand]]).
- Mobile pass leftover (added 2026-11-29; see [[mobile-pass-tasks]], [[mobile-pass]]): on a mouse-primary laptop with a touchscreen, a finger tap still fires mouseenter hover scramble/scale on Join us. Not fixed.

- Hero poster and chapter-frame images are unused since the CSS console replaced them (2026-11-29): `public/images/hero-console-*.{jpg,webp}` and `hero-ch1..4(-light).webp`. Safe to delete once the owner confirms the CSS console stays. Not deleted yet. See [[hero-css-console]].
- Desktop chapter story still pins for 400vh when the 3D desk cannot run (the console keeps drifting, nothing else changes with scroll). Consider skipping the pin in that case.
- Mobile Lighthouse perf to 90+ (release v1 2026-12-04: ~75 median locally on gzip proxy + artisan serve, TBT ~1.1s after the console fit fix; desktop 99. Remaining: hero console main-thread work, Speed Index ~3.8s; console keys/knobs fail target-size because of the 3D tilt, needs a layout decision. Was 85 as of 2026-11-29, Phase 7; options: content-visibility below the fold (+4, risky), drop Alpine on the homepage, render only the visible channels on phones, a real nginx/php-fpm host (+2)) (added 2026-11-29; see [[hero-css-console]], [[self-hosted-fonts]])
- Revisit the 3D desk with framing matched to the CSS console (added 2026-11-29; see [[hero-css-console]])
- ~~Decide the light-mode console: light surface, or keep the dark slab (it fades through grey)~~ **Resolved 2026-11-29:** light silver console (see [[homepage-full-improvement-decisions]], [[hero-css-console]]) (added 2026-11-29)
- Hard colour steps between alternating homepage sections below About (added 2026-11-29; see [[homepage-redesign]])
- Delete unused poster/frame images (same item as the 2026-11-29 entry above; owner OK first) (added 2026-11-29; see [[hero-css-console]])
- Lighthouse mobile on `artisan serve` (no gzip) is about 73 (median of 73/52/74); gzip static snapshot is 85. Consider precompressed assets or a perf pass in Phase 7 (added 2026-11-29; see [[homepage-full-improvement]], [[homepage-full-improvement-decisions]])
- Join form success copy "We'll message you within the week" needs owner confirmation (added 2026-11-29; see [[homepage-full-improvement]])
- Pending content TODOs from the homepage improvement (added 2026-11-29; see [[homepage-full-improvement]]): vision and mission (`ministry.vision`, `ministry.mission`), team list, `years_serving` stat, Messenger link, address, real photos
- `/join` without JavaScript has no services checkboxes (added 2026-11-29; see [[homepage-full-improvement]])
- Console strips under the desktop headline copy are not clickable (acceptable for now) (added 2026-11-29; see [[hero-css-console]])
- Audit 2026-11-29 leftovers (overnight audit; small, not fixed):
  - `--color-primary-dark` in `.dark` (resources/css/app.css) is still #0369A1 although its comment says "light blue in dark mode". Text links fail AA on navy (3:1). Fixed per view by adding `dark:text-primary`; recommend a separate `primary-link` token later so new views cannot repeat the mistake (the token is also a button fill, so do not just change it).
  - ~~`/join` page: the shared join form uses an `h3` step title directly under the page `h1` (fine on the homepage, where it sits under an `h2`). Add a heading-level prop to `x-join.form`.~~ Done 2026-11-30: title is h2 on /join, h3 on the homepage ([[join-modal-fix-and-audit]]).
  - Filament `/admin` dark mode uses Filament's default near-black, not the site navy (#0B1120). Decide if the panel should follow [[dark-palette-navy]].
  - Chrome logs "Transition was aborted because of invalid state. ViewTransition opt-in disabled" after form POST + redirect (login). Harmless (cross-document view transitions skip that navigation), but it shows as a console error.
- Controllable console hero follow-ups (added 2026-11-30; see [[hero-controllable-console]]):
  - Hold-vs-off: hidden tab or off-screen hero now holds the AudioContext instead of switching sound OFF. Owner sign-off needed.
  - JOIN US meter bars still run on their own GSAP timer (`join-button.js`), not the console meter loop.
  - LCD touch target is 24px (overflow hidden).
  - `fit()` shrink loop forces layout on each step; compute the overshoot once.
  - `planeScale()` measured at pointerdown may misread during the GSAP entrance.
  - Cleanup function does not cancel `sceneFrame` or close the AudioContext.
  - At 1024x768 the taller console sits behind the SEE SERVICE TIMES button edge. Buttons stay clickable and on top.
  - MAIN cap partly fades off the right edge on desktop (by design, full-bleed).
- Join modal fix and audit decisions (added 2026-11-30; see [[join-modal-fix-and-audit]]). Owner decides each; none changed yet:
  - ~~a. Symfony security update~~ **Done 2026-11-30:** owner approved and applied `composer update -W` to 8.1.12+; `composer audit` clean, suite green (see [[symfony-security-patch-2026-11-30]]).
  - b. Phone section rhythm: every section boundary is 192px (py-24 top and bottom), the reported "200px gap". Recommendation: change the CLAUDE.md rule to `py-16 sm:py-24 lg:py-32` and update `x-section`.
  - c. "Meet the head" wording. Recommendation: rename to "Meet the team lead" (owner to confirm the term).
  - d. Hero volunteers pill is 32px tall on phones (`console.css` `.hero-dock .hero-pill`) to fit the dock. Recommendation: keep 32px only if the dock cannot grow; otherwise raise to 44px and re-check the fit.
  - e. Hero console MUTE/SOLO/EQ keys about 33x15px. Already tracked by the MUTE/SOLO tap-size item above (not duplicated). Recommendation: include the EQ keys in that fix.
  - f. Placeholder "e.g. 0917 123 4567" at 60% opacity is below WCAG AA. Recommendation: keep as the owner asked, since placeholders are non-essential; or use 75% if the owner wants AA.
  - g. AVIF for gallery images (WebP srcset already present). Recommendation: defer to the Phase 7 performance pass.
  - h. Desktop gallery pin (ScrollTrigger `pin: true`, start `top 96px`) is reported by Chrome as a 0.83 layout shift twice while scrolling (field CLS about 1.7); no visible jump, load CLS 0. Recommendation: try `pinType: 'transform'` in the Phase 7 pass and re-measure; accept if no change.
  - i. Filament `/admin` controls under 44px (vendor UI). Recommendation: accept for now; revisit with the Filament theme decision ([[filament-widget-styling]]).
- Phase 7: Homepage mobile performance (Lighthouse) (added 2026-11-30; see [[join-modal-fix-and-audit]]). Lighthouse 12, mobile, local `php artisan serve`:
  - `/`: Perf 41, A11y 97, BP 100, SEO 92. Baseline without the join-modal changes: Perf 40 (pre-existing). LCP 4.7s, TBT about 3.5s (hero three.js and console code on the main thread). No text compression on the dev server (est. 368 KiB savings). Server response 680ms.
  - `/join`: 80/98/100/100 (TBT 220ms). `/login`: 88/100/100/66 (SEO 66 expected: auth pages are noindex on purpose).
  - Pushed 2026-11-30 with owner approval although Perf is below 90.
  - Recommendation: Phase 7 perf pass: defer or split hero 3D and console code on phones; gzip/brotli and cache headers on production; re-measure on the production server.
  - Other Lighthouse flags: target-size on console MUTE/SOLO keys (see the MUTE/SOLO item above); crawlable-anchors on the hero "next service" readout (an `<a>` without `href` that becomes a Watch link only while live; intentional).
- Apply flow v2 follow-ups (added 2026-11-30; see [[apply-flow-v2]], [[apply-sheet-teleport]]):
  - a. Tablet gap between Gallery and CH 06 is the standard 96+96px section padding (`py-24`), not a one-off. Ties to the open mobile section rhythm decision (item b in the join modal list above).
  - b. Success list says "Meet the head of the audio team" (owner brief wording). Pending the open "Meet the head" to "team lead" decision (item c above). Change both together.
  - c. "Not sure yet" experience/availability option uses the `users` icon because the local Tabler set has no heart icon. Owner to pick another icon or add the heart icon to the set.
  - d. Review nice-to-haves:
    - The `focusin` listener could be scoped to the sheet panel instead of the document.
    - Scrollbar-gap padding on `<html>` may still shift a fixed navbar on desktop. Check at 1024px and 1440px with a classic scrollbar.
    - Remove the now-unused `JoinApplication::roleLabel()` once nothing calls it.
    - Add a backfill test for the `roles` JSON column (existing `role` rows become `roles = [role]`).
- Equipment (from v1 build, 2026-11-30; see [[equipment-qr-loans]], [[equipment-qr-loans-tasks]]):
  - Overdue reminders (scheduler + Phase 5 notifications).
  - Optional in-app scanner for stock checks (`qr-scanner` npm; the phone camera already works in v1).
  - Stock-check mode: scan every item and update `last_checked_at`.
  - Phase 7: add "set `APP_URL` before printing QR labels" to `DEPLOY.md` and the production checklist.
  - Scan page runs one extra open-loan query (`stateFor`). Minor.
  - Decide on item delete (v1 retires items instead; see the owner questions in [[equipment-qr-loans-tasks]]).
- Equipment in-app scanner follow-ups (added 2026-12-01; see [[equipment-in-app-scanner]], [[equipment-in-app-scanner-tasks]]):
  - i. Consider also accepting the page's own origin in `parseLabel` (safe, keeps the redirect relative), so labels work when `APP_URL` differs from the real host (www vs apex, 127.0.0.1 vs localhost).
  - ii. Phase 7 checklist item: `APP_URL` must equal the public https URL (labels and the scanner depend on it).
  - iii. Dashboard "Borrowed by you" / Equipment card: `data-reveal` is applied only when loans exist. Make it consistent.
  - iv. Optional tap-to-start camera on iOS if repeated permission prompts annoy members.
- Dashboard cards use `rounded-2xl`; CLAUDE.md says `rounded-console` (6px). Align the whole member dashboard in one pass (owner decision) (added 2026-12-01; see [[dashboards]], [[training-records]])
- Training levels in duty roster (e.g. only `solo` can run FOH) (added 2026-12-01; parked from [[training-records]])
- Untracked `docs/COG-Audio-Feature-Guide.pdf` in repo root `docs/`: ask owner whether to track or ignore (added 2026-12-01)
- Simple UX kit follow-ups (added 2026-12-01; see [[simple-ux-kit]], [[simple-ux]]):
  - a. Phase 7 / PRODUCTION-CHECKLIST: confirm `APP_ENV=production`. `.env.example` has `APP_ENV=local`, and `/dev/kit` is guarded only at runtime by `app()->isLocal()`. Any future sitemap must exclude `dev.*` routes.
  - b. Owner choice: round step-tracker markers vs `rounded-console` (6px). See [[simple-ux-kit]].
- Simple UX member home follow-ups (added 2026-12-01; see [[simple-ux-member-home]]):
  - ~~a. `MemberTodo` repeats the "can this member take the cover?" rule (overlap with own duty, day they can't serve) that `DashboardController` also uses for the open-swaps list. Recommend moving that rule into one place (a `DutySwapService` method or scope) in Phase 4 (duty flows), then both call it.~~ **Done 2026-12-01:** `DutySwapService::coverableBy` ([[duty-ux-simple]]).
  - b. Announcements stay "unread" until the member taps Got it or reads them in the bell. Recommend later: mark an announcement notification read when the member opens the dashboard card list (needs owner OK on wording).
  - c. Navigation, guest layout, notification bell and modal still use `rounded-2xl`. Recommend aligning them to `rounded-console` in one layout pass.
- Simple UX admin inbox follow-ups (added 2026-12-01; see [[simple-ux-admin-inbox]]):
  - ~~a. `AdminTodo` and `AdminDashboardData` both compute empty seats and the "admins never serve" filter. Recommend moving that rule into one place (a scope on `DutyAssignment` or a roster service method) in Phase 4, then dropping the older "Needs attention" tiles, which the inbox now repeats.~~ **Rule moved 2026-12-01:** `DutyRosterService::seatsBetween` is the one place ([[duty-ux-simple]]). Dropping the older tiles is still open (owner decision).
  - b. (Duty cards done 2026-12-01: empty spots, declined and covers now open the week board.) Buttons open Filament index pages without filters (e.g. all join requests, not only pending). Recommend Phase 4 / Phase 6 Blade pages, or Filament `?tableFilters[...]` links once the filter names are stable.
  - c. Super-admin gets one aggregated card per kind ("All branches"). Recommend a per-branch breakdown line later if the owner asks.
  - d. Branch-admin does not see all-branch announcement drafts (by design of `Announcement::visibleTo`; the super-admin owns them).
  - e. The older admin dashboard cards still use `rounded-2xl`; align in the Phase 4 duty-flow pass.
- Duty flows simple follow-ups (added 2026-12-01; see [[duty-ux-simple]]):
  - a. Remove or change an assignment from the week board (today only Filament can remove a duty). Recommend a small "Remove" link on a chip inside the picker row, calling `DutyRosterService::remove`.
  - b. Declined duties keep no reason in the database (it travels in the admin notification only). If admins want to see "Why?" on the board, add a nullable `decline_reason` column (additive) and show it on the red chip.
  - c. The person asked to cover cannot say "I can't" (the requester now has "Ask everyone instead"). Recommend a "Not me" button that tells the requester and reopens the request to everyone.
  - d. A cover asked of everyone does not message anyone (same as before); it shows in "Duties that need cover". Recommend a branch-wide notification only if members miss them.
  - e. The duty card needs JavaScript for the "I can't" panel (Alpine). Without JS the member has "Yes, I'll serve" only. Recommend a no-JS fallback link to a plain page if old phones matter.
  - f. Week board assignments are silent until "Send to members" (the Filament roster still messages at once). Owner to confirm this difference is OK; alternative is to message on each pick.
  - g. The older admin dashboard "Needs attention" tiles and cards still use `rounded-2xl` and repeat the inbox. Recommend dropping the tiles and aligning the rest in one pass.
  - h. A branch with no events this week shows an empty board. "Create this month's services" still lives in Filament; recommend an in-board button later.

- Simple UX follow-up: other Filament forms (skills, events, equipment) still use developer wording; apply `terms.admin_form` style labels. Recommended: do with Phase 7 wording pass. See [[simple-ux-admin-forms]].
- Simple UX phase 7 follow-up: expired-link text says "branch head" (NewPasswordController, reset-password view, PasswordResetTest); rename to "your admin". Also services, users, team, gallery Filament forms still have developer wording. See [[simple-ux-join-login]].
- Reports v2 (added 2026-12-01; see [[reports]]):
  - Real attendance marking (needs a new column on `duty_assignments`; ask owner first).
  - Charts.
  - Equipment and training reports.
  - Scheduled emailed reports.
  - Admin reports page uses inline styles (no Filament custom theme); revisit in Phase 7 polish.
- Content-Security-Policy: skipped in v1 (2026-12-01). Alpine, Filament and three.js/GSAP need a tuned policy with nonces; try Report-Only first.
- A11y (Phase 7 slice 4, 2026-12-01): hero console keys (MUTE/SOLO, channel buttons) measure about 16-20px tall, below the 44px tap target. Recommend an invisible enlarged hit area (`::after` inset) or a larger key on phones; design-touching, owner to choose.
- A11y: gallery `<img>` tags have no intrinsic width/height. The tile box is fixed by CSS, so layout shift is already 0. To add the attributes, store width/height on gallery images at upload (backend, owner to approve).
- A11y: dashboard logs a browser console error "Transition was aborted ... ViewTransition" on every load after login. Likely a Livewire/Filament view-transition navigate. Recommend turning view transitions off for the member area and re-checking.
- Perf: Lighthouse is not installed and `npx lighthouse` needs a download, so no Lighthouse score yet. Measured locally at 360px (Playwright, `php artisan serve`): homepage LCP ~560ms, load ~580ms, 12 requests, ~424 KB transfer. Run Lighthouse on the staging host before launch.
- Member dashboard B follow-ups (added 2026-12-03; see [[member-dashboard-b]]):
  - 1. Site navbar is still `max-w-7xl`, so its edges do not line up with the wide member dashboard (1120px).
  - 2. Add a test for the "This week" day label at the Manila/UTC midnight boundary.
  - 3. Consider clearing `is_pinned` automatically when a pin expires (today the flag stays; the next pin replaces it).
  - 4. Local DB: `AnnouncementSeeder` skips if announcements exist, so the demo branch pin only appears after a fresh seed. Owner can pin one in `/admin/announcements` instead.
- Account settings (added 2026-12-03, owner request; build AFTER admin dashboard mix, see [[account-settings]]): one `/settings` page for every account (member and admin) with language (English default / Tagalog), theme, email notification on/off. Quick fix now: move the 2 Tagalog strings out of `lang/en/terms.php` (`all_set`, `count`) back to English.
- Admin dashboard mix follow-ups (added 2026-12-03; see [[admin-dashboard-mix]], [[admin-todo-per-row]], [[week-board-phone]]):
  - ~~1. PC/tablet `x-seat-chip` may still show empty spots in red (red is for covers only, see [[admin-red-only-covers]]).~~ **Done 2026-12-03:** declined and empty seats on PC/tablet now use the blue dashed Assign style from the phone board (`border-dashed border-primary bg-primary/5`, text-primary-dark / dark:text-primary); red stays only on covers; icon and word still distinguish states. See [[seat-chip-no-red]], [[week-board-phone]].
  - 2. "Trained" mark in the board picker needs a link between training skills and duty roles (see [[week-board-phone]]).
  - 3. Desktop week board as a real table like `week-board-desktop.dc.html`.
  - ~~4. Super-admin branch switcher query appears in two controllers; move it to `App\Support\AdminLinks`.~~ **Done 2026-12-03:** `AdminLinks::switcherBranches(User)` now used by DashboardController and RosterBoardController.
  - 5. `notifications.data->announcement_id` has no index; consider a column if notifications grow (see [[pin-seen-by-notifications]]).
  - 6. WeekBoardPhoneTest seat-chip regexes depend on attribute order and English "Empty"; recommend a `data-seat-state` attribute to select by (reviewer nit, 2026-12-03; see [[week-board-phone]]).
  - 7. `.vscode/settings.json` holds personal editor prefs (autoSave, scm.*) committed at owner request; owner may later gitignore it and keep only `tasks.json` (reviewer note, 2026-12-03; see [[dev-live-preview]]).
- Account settings v2 follow-ups (2026-12-03, from [[account-settings]] v1; see [[tagalog-strings]]):
  - 1. Many member-area texts are still hardcoded in Blade (not in `__()`); move them into `lang/en` so Tagalog covers the whole page.
  - 2. In-app (bell) messages are stored in English at send time; consider rendering them from keys so they follow the reader's language.
  - 3. Dates in emails and pages use English month/day names; consider `translatedFormat` with the Carbon `tl` locale.
  - 4. Filament admin panel and admin-only `terms` groups stay English; add Tagalog if admins ask.
  - 5. The profile page "Email me about my duties" master switch overlaps Settings > Emails; consider moving it into Settings (needs a test update).
  - 6. Windows filesystem is case-insensitive: a lang file named like a JSON key (`notifications.php` vs `__('Notifications')`) breaks pages. Keep lang file names distinct from sentence keys (hence `mail_text.php`).

## Parked from mobile pass (2026-12-05)
- Test flake: `SectionComponentsTest` icon test gets Livewire BLOCK markers from the shared compiled view cache under `--parallel`. Passes alone. Fix: separate compiled view path per worker. Suite on `feature/mobile-pass`: 2148 tests, 2145 pass, 2 skip, 1 flake. (see [[mobile-pass]])
- Lighthouse mobile perf (local, median 81; see [[mobile-pass]]). Top 3 fixes:
  1. JS bootup: app.js ~625ms, home.js ~616ms, console.js ~397ms scripting. Defer hero console and home motion init to idle on touch devices.
  2. Hero console key tap size (A11y target-size). Invisible enlarged hit area or larger keys on phones (owner to choose).
  3. ~22 KiB unused JS in home.js and ~23 KiB unused CSS. Split by section or lazy-init.
- Lighthouse SEO 69 locally is expected (local robots disallow). Re-check on production.

## Parked from admin-panel-restyle review (2026-12-04)
- The inline theme sync script in `resources/views/filament/head.blade.php` (and `x-site.theme-script` it includes) needs a CSP nonce or hash when a Content-Security-Policy lands. [[admin-panel-restyle]]
- ~~`MemberDashboardBTest` "counts action items..." is time-dependent (fails Fri/Sat).~~ **Done 2026-12-04** (release v1): test frozen on a Monday.
- Scheduled gear return reminder (automatic email/in-app for overdue loans; today only the admin "Remind" button exists). Found in the release v1 run (added 2026-12-04; see [[release-v1-run-decisions]])
- Remove large tracked files from git (docs/COG-Audio-Feature-Guide.pdf 15 MB, docs/design reference PNGs) if the owner agrees (added 2026-12-04; see [[release-v1-run-decisions]])
- Admin home "Seen by" counts (`AnnouncementPins::seenByMany`) scan `notifications.data` JSON with no index; cache ~60s or add an indexed `announcement_id` column when the table grows (added 2026-12-04, release v1 review)
- Phone numbers on member accounts (no column today; admins need a phone to reach a member who has not answered a duty). Parked 2026-12-04 (see [[duty-response-alerts]])
- Automatic "no answer after X hours" alert for duties (owner chose no timer on 2026-12-04; the admin "Duty replies" card is manual). See [[duty-response-alerts]], [[duty-response-alerts-decisions]]
## Parked from live-notifications (2026-12-04)
- Websockets / Laravel Reverb instead of 20s polling for notifications. [[live-notifications]]
- Live refresh of the week board grid when another admin changes it. [[live-notifications]]
- Browser push notifications (service worker, permission prompt). [[live-notifications]]
- Live refresh of the bell dropdown list (today: badge is live, list refreshes on reload). [[live-notifications]]

## Parked from QA step 3A (2026-12-04)
- Dead Filament `/filament/exports|imports` download routes return 500 for signed-in users (no exports/imports tables, no Exporter classes). Harmless; remove or add the tables if exports are ever built.

## Parked from QA step 3D (2026-12-04)
- Phone tap targets: Filament table rows on phones repeat status badges and names as 18-24px links (the row already has a 44px Edit/Open button). Idea: make the whole row card one 44px target or drop the duplicate cell links on `pointer: coarse`. Also the Filament bulk-select checkbox on phone cards is about 20px.
- Homepage hero console keys (MUTE/SOLO/KICK/SNARE, "NEXT" link) are 16-30px on a 360px phone. Left alone: hero console is a brand exception.
- `/admin/equipment/labels?ids=abc` with no Referer redirects silently instead of showing a message (only reachable by hand-editing the URL).
- QA server runs with CSRF skipped (app env is "testing"), so the 419 page could only be tested in Pest, not in the browser. A real browser 419 check belongs in the production smoke test.

## Parked from QA step 4 UI (2026-12-04)
- One confirm style: "Remove this date?" and "I can't" use the browser `confirm()`, "Delete account" uses the shared modal. A small shared confirm sheet (phone bottom sheet, PC modal) would make them match. Needs a design.
- `resources/views/partials/dashboard-borrowed.blade.php` is not included anywhere (old member home). Delete it once the owner agrees.
- Glossary vs admin nav: decide if "Join applications" -> "People who want to join" and "Covers & swaps" -> "Covers" in the Filament menu (design lock says keep for now).

## Parked from QA final review (2026-12-05)
- `lang/tl.json` is missing profile/layout `__()` strings (e.g. "Delete my account", "Skip to content", "Your details", "New password", "Current password"). Pre-existing gap; add the keys and Tagalog text. See [[qa-full-decisions]].
- `EquipmentLabelController` imports the Filament Notification and resource, so a web controller depends on the admin panel. Nit; move the logic behind a small service.
- `ux-button` primary uses `text-white` (convention nit, pre-existing). Use the theme token if it stops reading well.
- `tl` reports plurals are not parity-shaped with `en` (TODO owner check of the Tagalog wording). See [[qa-full-decisions]].
- Confirm the CSV exports send `Cache-Control: private` (the no-store rule covers signed-in pages; exports are not checked yet).

## Parked from mobile-perf (2026-12-05)
- Phone hero glitch (bug): on phones the hero text is visible, then disappears, then fades back about 1-2s after load. The hero entrance hides text after load on phones. Hurts Speed Index. Fix before the production Lighthouse run. See [[mobile-perf]], [[mobile-pass]].
- If production Lighthouse mobile Perf is below 90 (see [[mobile-perf]]):
  1. Hide the console shell until ready (about +5 on the local sample; console appears later).
  2. `content-visibility` on below-fold sections on phones (risky with ScrollTrigger; test pins first).
- Test flake: `SectionComponentsTest` icon test under `--parallel` (fixed by stripping HTML comments in dd3c5a3; root cause is the shared compiled view cache). Separate compiled view path per worker is still the clean fix. See [[mobile-perf]].
- Desktop Lighthouse not re-measured reliably after [[lazy-alpine-roots]]. Re-measure on the production host.

## Pre-launch (added 2026-12-05)
- Privacy Policy, Terms and cookie notice pages are missing. Pre-launch item, not started. Needs ministry wording from the owner and a feature spec in `Features/` before any build. See [[security-audit-skill-and-ai-safety-rules]] and `PRE-LAUNCH.md`.
- Unnamed `throttle:N,1` limits (duties, swaps, equipment, settings, roster) share one counter per user, so a busy member can hit 429 early. Give each group its own prefix (`throttle:30,1,duties` etc.) with a test. Found by reviewer 2026-12-05; the new notification and site-preview limits already use their own counters.
- `.vscode/settings.json` and `.vscode/tasks.json` are tracked but ignored by `.gitignore`; decide to keep (remove `/.vscode` rule) or untrack (`git rm --cached`).

## Security hardening (audit run-1, 2026-12-06)
- Remaining defense-in-depth notes from the audit report (section 6), not done in [[security-audit-fixes-2026-12-06]] (update 2026-12-06: items marked DONE below were finished in "Hardening batch 2" of that note): add a Content-Security-Policy; ~~add `trustHosts()`~~ DONE (batch 2); set `TRUSTED_PROXIES` to real proxy/Cloudflare ranges instead of `*` (DONE in the docs, batch 2; the owner still sets the real value on launch day); disable Filament's second login at `/admin/login`; stop invite and reset tokens sharing `password_reset_tokens` (a forgot-password request replaces a new member's invite link); make `EnsurePasswordChanged` cover the Blade admin routes (roster, swap approve, equipment labels); move the branch-move duty check inside the transaction (TOCTOU) and decide what happens to old-branch history after a move; define a retention rule for deleted accounts (join applications, notifications, sessions); ~~add `shouldSend` re-checks (NewJoinApplication role/branch, AnnouncementPosted audience, DutyAssigned still assigned)~~ DONE (batch 2); ~~strip leading NBSP/Unicode spaces in `DutyReport::safeCell`~~ DONE (batch 2); ~~reject `..` in `DeletesOldUploads`~~ DONE (batch 2); ~~make `/admin/preview-site` a POST~~ DONE (batch 2); run `composer audit` and `npm audit` before launch (run 2026-12-06: both clean; run again right before launch). Also DONE in batch 2: same-site check for `url.intended` in `HomeRedirect`, `assignGuest` branch check, `SkillPolicy::viewAny` branch check, `?branch=` 403 test.

## Needs owner: app redesign V14 (2026-12-07)
Skipped during the unattended V14 run because the brief says to ask first. See [[app-redesign-v14-auto-choices]].
- Edit the `CLAUDE.md` "Brand and content" section: one line pointing to [[app-redesign-v14-mix]] (6px `rounded-console` = homepage only; app pages use `rounded-card` 16px + soft shadow). The brief says "ask me before editing CLAUDE.md".
- Delete the now-unused `resources/views/layouts/navigation.blade.php` and `resources/views/partials/member-b/menu.blade.php` (replaced by the V14 shell, S2a). Not deleted: deleting needs owner OK.
- Delete unused admin nav partials (replaced by `x-admin-nav`, 2026-12-07): `resources/views/filament/mobile-nav.blade.php`, `sidebar-footer.blade.php`, `brand-where.blade.php`, `resources/views/partials/admin-home/sidebar.blade.php`, `rail.blade.php`, `bottom-menu.blade.php`, `more.blade.php`; and the now-dead Filament sidebar rules in `admin-skin.css` sections 2 and 5. Needs owner OK (deletes).
- Flaky test: `TrainingResourceTest` "labels accounts with the branch for a super-admin" fails when Faker makes a name with an apostrophe (HTML-escaped in the page). Fix: give memberB a fixed plain name in the test setup. Passes alone. DONE 2026-12-08: memberB now has fixed name 'Member Bravo'.
- Flaky under `--parallel`: `MailMarkdownEscapeTest` (5 tests failed once on 2026-12-07, pass alone and on rerun). Likely the same shared compiled-view cache race as `SectionComponentsTest`; per-worker compiled view path is the fix. CHECKED 2026-12-08: Laravel already gives each parallel worker its own compiled-view folder (view.compiled = storage/framework/views/test_N/...), so the shared-cache theory is wrong; a per-worker path fix is not needed. Cause still unknown; full --parallel run 2026-12-08 passed (2314 tests, 2312 pass, 2 skip).
- Delete unused `resources/views/partials/member-b/sidebar.blade.php` (V14 S4a). Needs owner OK.
- Owner check: V14 dashboard tile labels "Duties left this month" and "Waiting for cover" (see [[app-redesign-v14-auto-choices]] #26).
- Profile Name field has `autofocus` (pre-existing): on phones the keyboard may open on load. Consider removing autofocus on /profile. DONE 2026-12-08: autofocus removed from the Name field; test tests/Feature/ProfileNoAutofocusTest.php.
- Roster legend `terms.board.legend` says "red = can't make it" but declined seats are blue (pre-existing wording mismatch). Owner to confirm new wording.
- Roster drag-and-drop on desktop (V14 brief) not built: needs a new endpoint that returns eligible members for a dragged seat. Needs owner OK (new route).
- Members list (and other lists with a custom empty state): a search or filter with no hits still shows the "No members yet / Approve a join application ..." empty text. Suggest a separate "No matches. Clear the search or filters." text when a search/filter is on (resource change, V14 S6c found it). Owner to confirm wording.
- Event View page (`/admin/events/{id}`) is the disabled edit form (grey boxes). A read-only details list like the join application view would read better (resource PHP change, V14 S6d skinned it as one card only). Owner to confirm.
- `DutyReport::csv` uses `fputcsv()` without the `$escape` argument: PHP 8.4 prints a deprecation warning (seen in V14 S6e). Fix: pass `escape: ''` (or `'\'` to keep today's output byte-for-byte). Logic change, so left for the owner; the CSV is unchanged today. DONE 2026-12-08: both fputcsv calls pass escape: '\\' (same output as before, no PHP 8.4+ deprecation).
- Homepage theme toggle: since V14 S3 it runs the circle wipe (`data-theme-wipe`, shared `cogThemeWipe()`) on the public navbar too. The S7 homepage check found no other homepage change (no home/hero views or JS touched; `x-card`/`x-button` default output unchanged). Owner: keep the wipe on the homepage or limit it to app pages? (V14 S7)
- `x-cover-form` (open "Ask someone to cover" form) and `x-duty-card` (schedule page) still have 6px corners and 14px selects; restyle with the schedule page if it gets the V14 look. (V14 S7)
- Admin nav per-request cost (V14 reviewer, 2026-12-08): `x-admin-nav` rebuilds Filament navigation (`forgetInstance(NavigationManager)` → every resource `getNavigationBadge()` query), plus `todoCount()` and `LiveNotices::page()`, on every admin page and every Livewire request; the Overview counts the same data again. Suggest memoizing the built menu per request + user + branch and skipping badges when the page already passes `$todoCount`. Logic change, so parked (not a V14 look item). Measure on production data first.
- QR labels print page now loads the full `app.js` bundle + admin CSS (V14 S5b, for the shared admin nav). Print output was verified identical; owner should do one real browser print preview. Option: load a slimmer nav-only bundle there.

## Churches map follow-ups (added 2026-12-08; see [[homepage-churches-map]])
- BranchSeeder `forceFill` overwrites name and is_main on every reseed (pre-existing). Set them only when the branch is new.
- 7 stale homepage tests fail against the immersive homepage. Update or remove:
  - AuthDashboardRedirectTest "header in place during admin preview"
  - HomepageJoinFormTest "join form up lazily"
  - HomepageLayoutTest "phone menu full screen" and "Member Login in the header from tablet"
  - HomepageServicesGalleryTest "photo track scroll-snap", "Sunday two-up grid", "gallery lightbox lazily"
- Church logo images are about 170 KB each (webp). Make small square versions. COG Dasma logo: owner to send the official image (currently `public/images/cog-church-logo-256.png`).
- Pin label overlap on 360px phones (Dasmariñas and Jabez labels touch).
- Dev environment: recurring "Maximum execution time of 30 seconds" timeouts on random file loads (46 in the log since 2026-11-24). Not app code. Main cause found 2026-12-08: OPcache was full in the owner's `php.ini`; limits raised (backup `php.ini.bak-2026-12-08`), so restart `php artisan serve`. If it still happens: Windows Defender exclusions for the project folder and `php.exe`, and close leftover PHP processes.

## Clean platinum theme follow-ups (added 2026-12-09; see [[clean-platinum-theme]])
- e. 360px real-device check pending for `/` and `/login` in the platinum palette (light and dark). Owner to check on a phone. PR #2 merge blocker (2) (2026-12-09).
- f. Owner review of the platinum look (light and dark) on `/` and `/login`; branch `feature/clean-platinum-theme`, pushed 2026-12-09, PR #2 open (https://github.com/Loucho09/cog-audio-ministry/pull/2), not merged. Also PR #2 merge blocker (3): on-screen keyboard focus check of the homepage Join button and links.
- ~~g. 4 unrelated failing tests seen during the platinum run: TrustedHostsTest (x3) and SecurityHeadersTest (HSTS).~~ **Done 2026-12-09, commit 2ef047d:** test bugs, not the `.env`. Cause: the trusted-hosts test overrode `TrustHosts`, but `bootstrap/app.php` uses `TrustHostsExceptHealthCheck`; the HSTS test requested `localhost` while `APP_URL` is the Laravel Cloud domain. Tests fixed, app code unchanged (see [[security-audit-fixes-2026-12-06]]).
- ~~h. **8 tests failing in the password-change area** (added 2026-12-09; see [[recovery-email]], [[clean-platinum-theme]]): `PlainAuthWordingTest` (x6, "plain weak password messages on the forced change screen"), `TemporaryPasswordTest` (x1), `ProfileSettingsV14Test` (x1). Cause: the uncommitted recovery-email work replaces the old "change temporary password" screen (`password.change`) with the "Secure your account" setup page (`security.setup`). Owner decided 2026-12-09 to leave these for the recovery-email work to update. The full suite must be green before merging `feature/clean-platinum-theme`. PR #2 merge blocker (1) (2026-12-09).~~ **Resolved 2026-12-09:** the full suite passes on `feature/clean-platinum-theme` at 151b6dd (2,375 passed, 2 skipped) with the recovery-email work not in the tree.

## Login immersive follow-ups (added 2026-12-09; see [[login-immersive]], [[login-immersive-exception]])
- a. Hardcoded English 'Show password' / 'Hide password' aria-labels and 'Skip to content' (pre-existing) -> move to `lang/en`.
- b. Optional `destroy()` for `login-dust` (stop the canvas and listeners on page leave).
- c. ~~CLAUDE.md brand-exception line still says "HOMEPAGE `/` ONLY".~~ Done 2026-12-09: line now says `/` AND `/login` ONLY.
- ~~d. 4 TrustedHostsTest / SecurityHeadersTest HSTS failures come from the local `.env` (APP_ENV=production and a live APP_URL). Not this feature. Fix the local `.env`.~~ **Resolved 2026-12-09, commit 2ef047d:** they were test bugs, not the `.env` (see clean platinum item g).

## Password pages follow-ups (added 2026-12-09; see [[password-pages-immersive]])
- a. Reset page: the "passwords match" live region announces on every keystroke (pre-existing). Debounce it.
- b. Test that the reset page's two password fields have unique error ids.

## Test suite notes (added 2026-12-09)
- a. Trusted-hosts / HSTS failures seen once more on `feature/clean-platinum-theme`: 3 `TrustedHostsTest` "rejects" tests got 200 and `SecurityHeadersTest` HSTS missing. Did not reproduce in an ordered partial rerun or in a clean full rerun (2373 passed, 2 skipped, 0 failed, 619s; Pint passes). Likely cause: another agent running tests or editing files at the same time. No code change. If they come back, suspect leaked static state: `Symfony Request::setTrustedHosts()` is static, and tests that switch to production via `detectEnvironment` make `TrustHostsExceptHealthCheck` apply. Check the test setup resets it.
- b. `GalleryUploadTest` once failed with "FilesystemIterator: Failed to open directory" on Windows. Flaky file lock, not a real bug. Re-run before investigating.
- c. Flaky test (seen 2026-12-12): `tests/Feature/DutyResponseAlerts/PrivateMessageEditTest.php:45` ("keeps the saved recipient...") fails when Faker makes a name with an apostrophe (`O'Connell`): `assertSee` looks for the escaped form. Same cause and fix as the old `TrainingResourceTest` one: give the members fixed plain names in the test. Passes alone. DONE 2026-12-12: the second member now has the fixed name 'Ben Cruz'. Blade pages are not affected (they escape the same way assertSee does); only Filament pages are.
- d. Stray debug file `tests/Feature/Auth/TmpDebugTest.php` was deleted by the owner (2026-12-09). Keep debug tests out of commits.
- ~~c. Main does not yet contain the test fix `2ef047d`.~~ Done 2026-12-09: PR #2 merged (`bff309a`), so main has it.

## Open owner questions (added 2026-12-09; see [[mobile-header-login]], [[homepage-immersive]])
- a. Admins in "View site as visitor" mode see "Dashboard" on the mobile header, which breaks "same as guest". Should they see "Login" instead?
- b. Wording: mobile pill says "Login", desktop says "Log in". Unify?
- c. Signed-in browser check of the mobile header is pending (needs `php artisan db:seed` locally). Only the test covers it so far.
- d. Stray untracked `tests/Feature/Tmp/HstsProbeTest.php` debug file (repo `tests/Feature/Tmp/`). Owner to delete. DONE 2026-12-09: owner deleted it.

## Recovery email follow-ups (added 2026-12-09; see [[recovery-email]], [[recovery-email-decisions]])
- a. 2FA for admins. Filament MFA needs `pragmarx/google2fa`: a new package, ask the owner first and note the reason in `Decisions/`.
- b. Tagalog copy for `lang/en/security.php` (English only today; Tagalog falls back to English).
- c. Delete the unused `resources/views/auth/change-password.blade.php`. Needs owner OK (delete).
- d. Let users remove their own recovery email (today only the admin "Clear" action and the Settings change flow exist; check the policy and the audit event first).
- e. Show recent security events in `/settings` (table `security_events` already exists).
- f. Verify route still uses `throttle:6,1` per IP. Consider a named limiter (like `recovery-email`) so the counter is not shared with other routes.
- g. Local `.env` has `APP_ENV=production`, so migration `2026_12_09_100000_add_recovery_email_to_users_table` is still pending locally. Run it (with a backup) before the local browser check.

## Simple roster follow-ups (added 2026-12-09; see [[simple-roster]])
- a. Month roster view ("event roster", Kyle's request, like Romel's December Excel sheet): one table per Sunday, duty roles as rows, the day's services as columns (Main slot / Mid slot), names in cells, empty cells visible. Read-only first, then printable and shareable. Owner questions: is "Preacher" in scope (not an audio duty today)? Are Main and Mid two separate services in `services`? Real role names: Mix man, Wing man, Stage tech, GB Sanc, Overflow, Runner, Broadcast, Live segment.
- b. Picker without a page reload (v2 of the board).
- c. Kyle's "naubos yung FOH roles": in `/admin` a role can be picked once per event, so a second person goes in "How many people?". The new Add event sheet uses − / + steppers, which removes that confusion.
- d. Owner to delete the stray `tests/Feature/Roster/TmpDebugTest.php` (agent delete was blocked). Needs owner OK (delete).
- e. Pre-existing order-dependent error: `tests/Feature/RecoveryEmail/SecureAccountFlowTest.php:233` calls `security()`, which is defined only in `AccountSecurityTest.php` (seen since commit 7daf632). Move the helper to a shared place or inline it.
- f. Confirm the real host ministry list with Kyle (placeholder in `config('ministry.host_ministries')`: Youth, Women's, Men's, Kids, Music, Other). Owner TODO.
- g. Regular event from a service was not clicked in the browser check (Trece has no services). Check on Dasma before launch.

## Accounts redesign follow-ups (2026-12-11; see [[accounts-platinum]])
- [x] Done 2026-12-11: security update for Laravel, Carbon and Guzzle. See [[accounts-platinum-test-checklist]].
- Unused files to delete when the owner agrees (delete needs OK; never delete without it):
  - `views/components`: app-shell, bottom-tabs, icon-rail, pill-nav.
  - `views/layouts/navigation`.
  - `views/partials/member-b`: menu, sidebar.
  - `views/partials/dashboard-training`, dashboard-borrowed, member-todo.
  - `views/partials/admin-home`: rail, bottom-menu, more, sidebar.
  - `views/filament`: mobile-nav (also listed in `tailwind.admin-home.config.js`), brand-where, sidebar-footer.
- Join applications asks the database once per pending row whether the email has an account. Look them up in one query.
- `/dev/kit` toggle rows have no account CSS (local only, no effect on production).
- Tagalog strings are missing for alerts, profile, gear and contact settings. These fall back to English. See [[tagalog-strings]].
- The 404 and 403 error pages still have the old square blue look.
- Not tested yet: a real phone, Safari, Firefox and a screen reader.
- Two tests depend on the local setup, not on the code: `EquipmentLabelsTest` (QR scan, 3 cases) fails when `APP_URL` is http, and `RosterBoardLookTest` (1 case) fails without `public/hot`. Make them set what they need. Found 2026-12-11, see [[email-links-fix]].

## Planned next (owner, 2026-12-11)
- (a) ~~Regular volunteers~~ **Built 2026-12-11** on `feature/regular-volunteers`, owner check pending. Same duty every week (no turns). See [[regular-volunteers]], [[regular-volunteers-decisions]].
- (b) **Step 1 built 2026-12-11** on `feature/phone-push`: bell messages also go to the phone (web push for Android and iPhone home screen). Real phone test on the live site pending. See [[phone-push]], [[phone-push-decisions]].
- (b) **Step 2 (Android app):** a loud alarm 2 hours before a duty, only with the member's permission. Spec: [[android-app]], approved. **Built 2026-12-12** (all five slices, final review done, ready for a real-phone test). Waiting for the owner's steps and the real-phone test; guide in `android/RELEASE.md`. See [[android-app]], [[android-app-decisions]]. Needs the Google developer account.
- Phone messages follow-ups (added 2026-12-11; see [[phone-push]]):
  - Wording for computers and iPads. The card says "this phone" everywhere; an iPad sees "this iPhone".
  - A switch per kind of message (today one switch per phone).
  - Number on the app icon (badge).
- Follow-up: PHPUnit memory limit. The full suite needs more than 256 MB locally; 1G works.
- Follow-up: `resources/views/components/home/team.blade.php` is unused and still holds the old TODO cards. Delete only with owner OK (see [[team-and-photo-fix]]).

## Regular volunteers follow-ups (added 2026-12-11; see [[regular-volunteers]])
- Admin > Events > "New event" does not fill regulars. Only the month button and Add event do. Owner to decide.
- Add event does not say which regulars were skipped.
- Two admins on the same member page: the last save wins.
- Lowering a service's spots below its regulars gives no warning.
- Create the month's services automatically (today one button a month).
- Rotation or turns between regulars (owner chose no turns for now).
- Test-order problem (seen once, 2026-12-11): `tests/Feature/Mail/ConsoleMailTest.php:32` failed when `QaFull/CrossBranchTest` ("forging ?branch= on the overview") ran before it. Passes alone and in the normal order.

## Parked from site unify and polish v1 (2026-12-23)
See [[site-unify-polish]].
- OWNER: update CLAUDE.md brand section; the immersive look now covers every public page and plain-card guest page ([[public-site-immersive-look]]); it still says "/ AND /login ONLY".
- OWNER decision: pre-existing bug, Log out does nothing on the forced password and recovery setup steps (logout form nested inside the step form in `security/setup/password.blade.php` and `recovery.blade.php`; fix = move the include below `</form>`).
- v2: member area, roster and `/admin` adopt the shared tokens; Training locked-lesson grouping.
- v2 cleanup: one panel class, one section-heading class, one action-row class (duplicated CSS across serve/churches/join); token-multiple durations (`calc(var(--t-slow) * N)`) to named exceptions.
- Delete candidates (ask owner): `x-site.navbar`, `x-site.footer`, `auth/change-password` view, plain-card branch of `layouts/guest`.
- `tests/e2e/join_modal.py` and `auth_redirect.py` still drive the removed `#mobile-menu`.
- Signed-in members no longer get Profile/Log out in the public header (only Dashboard); owner to confirm (ruling R7).
- No map on church pages (R11); orange draft notice on legal pages; `ChurchPages::description` promises service times even when none; page-head kicker repeats the ministry name.
- Member `/dashboard`: `.mh-you-yes` contrast 4.07:1 (pre-existing) and label-content-name-mismatch.
- Homepage About 3D shape shrinks to a dot at 1440; shader matrix tidy in `scene.js`.
- /join before the page script loads: "Step  of 3" (empty step number; fix `<span x-text="step">1</span>`), Continue enabled, and an empty card after a failed post.

## Parked: New homepage look (added 2026-12-23)
- Owner's words: they don't like the current homepage's colours and section layout. On 2026-12-23 the owner asked to stash the new design and leave the homepage unchanged. Mockup: https://claude.ai/artifact/K2sVvGz7i37ys9mxjpid9i
