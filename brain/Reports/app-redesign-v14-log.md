# App redesign V14 — progress log
Spec: [[app-redesign-v14]] · Tasks: [[app-redesign-v14-tasks]] · Decision: [[app-redesign-v14-mix]]

## 2026-12-07 07:25 — S1 decision + tokens
Changed:
- `brain/Decisions/app-redesign-v14-mix.md` new decision (accepted)
- `brain/Decisions/card-style-and-section-rhythm.md`, `admin-home-design-lock.md` marked superseded for app pages
- `resources/css/tokens.css` radius, shadow (light + dark), motion tokens
- `tailwind.config.js` `rounded-card/inner`, `shadow-card/lift`, `duration-fast/base/slow`, `ease-out-soft`
- `brain/Features/app-redesign-v14.md`, `brain/Tasks/app-redesign-v14-tasks.md` spec + slices
Branch: `feature/app-redesign-v14` (from feature/dashboard-redesign 617b4e2).
Next: S2 shared components, after owner OK.
Tests: 2212 (2210 pass, 2 skip). Build OK. Committed.
Need from owner: OK on tokens; OK to edit CLAUDE.md "Brand and content" line.

## 2026-12-07 14:05 — S2a app shell (member layout)
Changed:
- new `components/app-shell`, `pill-nav`, `icon-rail`, `bottom-tabs` (top bar, sliding pill nav, 64px rail, phone tabs + raised Scan)
- `layouts/app.blade.php` uses the shell; `dashboard.blade.php` drops the old member-b bottom menu
- `tabler-icon` new icons; `lang/en/terms.php` `shell.*` strings
- `tests/e2e/v14_shots.py` screenshot + console + 360px check script
Tests: 2212 (2210 pass, 2 skip). Build OK. Pint OK. Playwright member + branch-admin: 0 problems. Committed.
Choices: see [[app-redesign-v14-auto-choices]] #5-#11.
Next: owner-reported admin nav bug (3 different admin menus) before S2b.

## 2026-12-07 14:10 — Update to owner
1. Slices done: S1, S2a (+ commit 957cd1f). Left: admin nav fix (in progress), S2b, S3, S4a-e, S5a-b, S6a-e, S7.
2. Files: app-shell, pill-nav, icon-rail, bottom-tabs (new); layouts/app, dashboard, tabler-icon, lang terms; tests/e2e/v14_shots.py.
3. Tests 2210 pass / 2 skip; build OK; Playwright 0 problems.
4. Next: owner bug "3 different admin navigations" -> one admin nav source for Filament, /admin, /roster, labels (feature-lead building).

## 2026-12-07 15:45 — Admin nav fix (owner bug: 3 different admin menus)
Changed:
- new `app/Support/AdminNavigation.php` (one source) + `components/admin-nav.blade.php` (top bar, rail, phone tabs, one More sheet)
- `AdminPanelProvider` Filament nav off + BODY_START hook; `admin-shell`, `admin-layout`, `overview`, `equipment/labels` (screen only, print untouched), `admin-home/header`, `filament/head`
- `admin-skin.css` section 16 V14 look (16px cards, soft shadow, pills); `admin-home.css`, `tailwind.admin-home.config.js`; `AdminHome::todoCount()`
- tests: new `AdminNavigationUnifiedTest` (7), `tests/e2e/v14_admin_nav_same.py`; 7 existing admin tests updated for new markers
Tests: 2219 (2216 pass, 2 skip, 1 known flake TrainingResourceTest, passes alone, Backlog). Build OK. Pint OK. Playwright branchadmin 7 + superadmin 9 pages: 0 problems. Menu identical on every page at 390/834/1440. Screens: `docs/design/app-redesign-v14/built/admin-nav-fix/`. Committed.
Next: S2b (stat tile, toggle row, sheet, card/button/skeleton).

## 2026-12-07 16:50 — S2b shared components
Changed:
- new `components/stat-tile`, `toggle-row`, `sheet`; `resources/js/sheet.js`, `app-motion.js` (count-up once); `app.js` registers them
- `app.css` `.app-lift` hover lift (desktop mouse, not reduced motion) + `[data-enter]` CSS fade-up stagger
- `card`, `button`, `skeleton` new `look="app"` prop (homepage output unchanged); `terms.sheet.close`; `/dev/kit` CH 04 demo
- new `tests/Feature/AppComponentsTest.php` (10)
Tests: 2229 (2227 pass, 2 skip) on rerun; first run had a parallel-only flake in MailMarkdownEscapeTest (passes alone, Backlog). Build OK. Pint OK. Playwright member `/ /dashboard /profile` + visitor `/dev/kit`: 0 problems. Committed.
Next: S3 theme circle wipe (site + admin).

## 2026-12-07 17:10 — S3 theme circle wipe
Changed:
- `site/theme-script` shared `cogThemeWipe()`; `site/theme-toggle` uses it (`data-theme-wipe`)
- new `resources/css/theme-wipe.css`, imported by `app.css` + `filament/admin-skin.css`
- `tests/Feature/DarkModeTest.php` 5-page wiring dataset
Tests: 2235 (2233 pass, 2 skip). Build OK. Pint OK. Playwright member `/ /dashboard`, branchadmin `/admin /roster`: 0 problems; click check: wipe runs, instant under reduced motion, no console errors. Mid-wipe shots `built/theme-wipe-*-1440.png`. Committed.
Next: S4a member dashboard.

## 2026-12-07 17:45 — S4a member dashboard
Changed:
- `dashboard.blade.php` new top layout (greeting, pinned blue card, stat tiles, 1/2/3-col grid), old sidebar + double phone padding removed
- `partials/member-b/` header, pinned, todo, week, gear, updates, announcements restyled; new `next-duty`
- `lang/en/terms.php` 9 `terms.home.*`; new `tests/Feature/MemberDashboardV14Test.php` (8); `MemberDashboardBTest` 2 tests follow the shell rail
- `tests/e2e/v14_shots.py` scrolls through the page before full-page shots in `--motion` mode
Tests: 2243 (2241 pass, 2 skip). Build OK. Pint OK. Playwright member /dashboard: 0 problems. Committed.
Polish for S7: lower-section buttons (cover, availability) still square corners.
Next: S4b notifications.

## 2026-12-07 18:10 — S4b notifications
Changed:
- `notifications/index.blade.php` messages-style app card, All/Unread pill tabs, Today/Earlier groups, empty states
- `components/notification-item` optional `look="app"` (bell dropdown unchanged); `lang/en/terms.php` `notices_page`
- new `tests/Feature/NotificationsInboxV14Test.php` (6); `ProfileTest` V14 card assertion
Tests: 2249 (2247 pass, 2 skip). Build OK. Pint OK. Playwright member + branchadmin /notifications: 0 problems. Committed.
Next: S4c profile / settings / change password.

## 2026-12-07 18:35 — S4c profile / settings / change password
Changed:
- `profile/edit` header card (avatar, branch, role chips), skills chips, app cards; 4 profile partials pill buttons + toggle-row
- `settings/edit` grouped cards, toggle rows, radio rows, sticky save on phone
- `auth/change-password` strength hint (visual only) + sticky save
- `components/toggle-row` disabled rows send nothing, `describedBy`; `lang/en/terms.php` profile_page + password_strength
- new `ProfileSettingsV14Test`; `ProfileTest`, `QaFull/Step4SwitchesTest`, `Settings/SettingsPageTest` follow new markup
Tests: 2264 (2262 pass, 2 skip). Build OK. Pint OK. Playwright member + branchadmin /profile /settings: 0 problems. Committed.
Next: S4d scan + equipment item.

## 2026-12-07 19:00 — S4d scan + equipment item
Changed:
- `equipment/scanner` full-screen phone camera, viewfinder, torch/flip pills, app card on PC
- `equipment/scan` big item card + action area, sticky Borrow on phone; `_return-form` return tiles (same form/route)
- `js/equipment-scanner.js` `canFlip` + `flipCamera()`; `lang/en/terms.php` gear.* keys (torch no longer hardcoded)
- new `tests/Feature/Equipment/ScanV14LayoutTest.php` (4)
Tests: 2268 (2266 pass, 2 skip). Build OK. Pint OK. Playwright member /scan + /e/{token}: 0 problems (headless shows no-camera state). Committed.
Next: S4e confirm-password + verify-email.

## 2026-12-07 19:25 — S4e confirm password + verify email
Changed: `auth/confirm-password` (x-password-input, pill), `auth/verify-email` (pill resend/log out, aria-live status); new `tests/Feature/AuthCardsV14Test.php`.
Tests: 2273 (2271 pass, 2 skip). Build OK. Pint OK. Playwright member /confirm-password + visitor /login: 0 problems. Committed.
Next: S5a roster board.

## 2026-12-07 18:58 — Time correction + S5a pause
Note: the headings "17:45" to "19:25" above were estimated, not read from the clock. They are too late. In real clock time S4a to S4e were committed between about 17:10 and 18:40. From here on, times come from the system clock.
S5a roster board: the agent stopped early on the 5-hour usage limit before editing any file (tree clean). Resumed after the reset.

## 2026-12-07 19:18 — S5a roster board
Changed: `roster/board.blade.php` (app column cards, status pills, x-sheet picker, phone snap scroller + chips), `components/seat-chip` (full pill); new `tests/Feature/Admin/WeekBoardV14Test.php` (5).
Tests: 2278 (2276 pass, 2 skip). Build OK. Pint OK. Playwright branchadmin + superadmin /roster: 0 problems; admin nav still identical; phone sheet shot `built/branchadmin-roster-sheet-390-light.png`. Committed.
Not built: desktop drag-and-drop (needs new endpoint, Backlog).
Next: S5b QR labels (screen only).

## 2026-12-07 19:33 — S5b QR labels (screen only)
Changed: `equipment/labels.blade.php` (screen toolbar card, preview card; print block untouched), `lang/en/terms.php` (2 strings), `tailwind.admin-home.config.js` (content paths), `EquipmentLabelsTest` (+1).
Print check: before/after print-media screenshots byte-identical (light + dark); PDF 1 page, same size (6 bytes differ = creation date).
Tests: 2279 (2277 pass, 2 skip) on rerun; agent's run had the known MailMarkdownEscapeTest parallel flake. Build OK. Pint OK. Playwright 390/834/1440 light+dark: no console errors, no sideways scroll; admin nav identical. Committed.
Next: S6a Filament panel + admin-skin tokens.

## 2026-12-07 23:09 — S6a Filament panel + admin-skin tokens
Changed: `filament/admin-skin.css` (section 1 one set of V14 skin tokens, section 16 uses them, floating layers lift shadow + sheet scrim, no hex, header comment), `AdminPanelProvider` (comment: shared nav is the rail + pill top bar, no `sidebarCollapsibleOnDesktop`), `tests/Feature/Admin/AdminPanelSkinTest.php` (+2).
Admin nav untouched (same `x-admin-nav` on Filament, overview, roster, labels).
Tests: 2281 (2279 pass, 2 skip). Build OK. Pint OK. Playwright branchadmin `/admin /admin/join-applications` + superadmin `/admin /admin/branches`, 390/834/1440 light+dark + 360: 0 problems. Screens `built/s6a/`. Not committed (run brief).
Choices: [[app-redesign-v14-auto-choices]] #49-#51.
Next: S6b Overview.

## 2026-12-07 23:22 — S6b Overview
Changed:
- `partials/admin-home/` main, header, switcher, pinned, boxes, todo, services, activity, replies: V14 app look (16px cards + soft shadow, pills, solid-blue pin hero, stat-tile numbers with count-up, `[data-enter]` entrance). Wording, order, data and links unchanged; same partials on `/admin` and the admin `/dashboard`.
- new `resources/css/app-motion.css` (entrance + lift, moved out of `app.css`), imported by `app.css` + `filament/admin-skin.css`; `filament/admin-home.css` lift shadow in the scoped build
- new `resources/js/admin-motion.js` (count-up + entrance in Filament), `vite.config.js` input, `filament/head.blade.php` loads it
- new `tests/Feature/Admin/AdminOverviewV14Test.php` (7: cards, count-up boxes + cross-branch counts, pin hero, switcher pills, /dashboard same markup, motion wiring, member/guest/cross-branch denial)
Admin nav untouched.
Tests: 2288 (2286 pass, 2 skip). Build OK. Pint OK. Playwright branchadmin + superadmin `/admin`, 390/834/1440 light+dark + 360: 0 problems. Screens `built/s6b/`. Not committed (run brief).
Choices: [[app-redesign-v14-auto-choices]] #52-#57.
Polish for S7: live pop-up toasts still 6px corners.
Next: S6c List pages.

## 2026-12-07 23:43 — S6c List pages
Changed:
- `filament/admin-skin.css`: new section 17 (rows, bulk strip, LIVE-red destructive buttons / menu items / dialog icon, roomier pill menu items, round page pills with ink current page, pill per-page + phone sort pickers); scrim alias reads the new token; phone row button centred without `transform` (fixes the ⋮ menu opening under the next row on phones)
- `tokens.css`: `--scrim` per theme (dark scrim was invisible on navy)
- new `tests/Feature/Admin/AdminListPagesV14Test.php` (7: skin rules + tokens only, phone actions no transform, branch admin list + cross-branch hidden, super admin all branches, member/visitor denied)
Admin nav untouched (nav-same check: 0 problems).
Dialog check (S6a leftover): Join applications row ⋮ menu + Reject confirm dialog opened and cancelled (no data changed) at 1440/834/390, light + dark, both admin roles: 16px window, lift shadow, scrim light `console`/40, dark slate-950/70.
Tests: 2295 (2293 pass, 2 skip). Build OK. Pint OK. Playwright branchadmin + superadmin `/admin/join-applications /admin/users /admin/equipment /admin/events /admin/announcements`, 390/834/1440 light+dark + 360: 0 problems. Screens `built/s6c/` (incl. `states-*` menu, dialog, bulk, empty). Not committed (run brief).
Choices: [[app-redesign-v14-auto-choices]] #58-#63.
Next: S6d Forms.

## 2026-12-08 00:07 — S6d Create / edit / view forms
Changed:
- `filament/admin-skin.css`: new section 18 (16px fields below 640px incl. mono dates and select search; LIVE-red validation message, edge and label; dashed 12px upload zone with a primary "Browse"; repeater rows as page-colour inner tiles, LIVE-red delete, primary outline "Add a spot"; switch on = `button` blue; mono console labels on read-only details; the event View form in one card; fieldsets; hairline above one-card form actions from 640px). Section 15 phone Save band: sticky below 640px only, card-footer look (round bottom) in one-card forms, page-wide band on the page colour in section-card forms (side overhang fixed).
- new `tests/Feature/Admin/AdminFormsV14Test.php` (6: skin rules + tokens only, phone sticky band, branch admin own-branch edit, cross-branch event edit / view + join application view 404, super admin any branch + details + create, member/visitor denied)
No published Filament views, no resource PHP. Admin nav untouched.
Validation check: empty Create on gear (browser `required` check off in the test browser only): server errors shown in LIVE red at 390 light and 1440 dark; nothing saved (gear count 40 before and after). No upload or Save done.
Tests: 2301 (2299 pass, 2 skip). Build OK. Pint OK. Playwright branchadmin `/admin/events/2/edit /admin/join-applications/1` + superadmin `/admin/equipment/create /admin/events/1`, 390/834/1440 light+dark + 360: 0 problems. Extra check (no shots kept): superadmin gallery/announcement/team create, service/member/gear/branch edit; branchadmin gear edit, training create: 0 problems (branchadmin `/admin/skills/create` is 403 by policy, as expected). Screens `built/s6d/` (26, incl. `states-*` validation). Not committed (run brief).
Choices: [[app-redesign-v14-auto-choices]] #64-#72. Parked: event View as a details list (Backlog "Needs owner").
Next: S6e Reports.

## 2026-12-08 00:16 — S6e Reports
Changed:
- `filament/pages/reports.blade.php` (our own view, scoped `.cog-admin-home` build): Overview look. 16px cards + soft shadow, pill fields (16px on phone, one column), primary outline "Download CSV" pills, CH 01-05 as stat tiles (sr-only value + count-up), decorative reply-rate meter per member (phone; next to "Replied" from `lg`), phone "no reply" count `warn` when above 0, hairline table rows with a soft hover. Entrance on first load only (not after a filter change). Wording, columns, filters, data and downloads unchanged. No PHP, no skin CSS, no published Filament views.
- new `tests/Feature/Admin/AdminReportsV14Test.php` (8: cards + pills, stat tiles count-up, meter, no entrance replay on filter change, branch admin own branch only, super admin all branches + picker, both CSVs still download, member/visitor blocked)
Admin nav untouched.
Export check: `DutyReport` untouched; md5 of both CSVs (3 admin accounts, fixed period) identical before and after. Reports has no print styles; the admin print block is unchanged.
Tests: 2309 (2307 pass, 2 skip). Build OK. Pint OK. Playwright branchadmin + superadmin `/admin/reports`, 390/834/1440 light+dark + 360: 0 problems. Screens `built/s6e/` (12). Not committed (run brief).
Choices: [[app-redesign-v14-auto-choices]] #73-#78. Parked: `fputcsv` deprecation warning in `DutyReport` (Backlog "Needs owner").
Next: S7 Final QA.

## 2026-12-08 00:44 — S7 Final QA (polish + check)
Changed:
- `components/live-notices`: toasts `rounded-card` + `shadow-lift`, round close x and Open link (parked #57)
- `tailwind.config.js` new `scrim` colour (`var(--scrim)`); `x-sheet`, `x-admin-nav` (phone More + user menu), `x-app-shell` phone menu use `bg-scrim` (parked #60; dark scrim now visible)
- `dashboard.blade.php` + `components/duty-row`: lower-section buttons pills, tags round, "Can't serve" fields 12px with 16px text on phone (parked S4a polish)
- `x-app-shell` logo link 44px wide on phone
- `filament/admin-skin.css` new section 19: visible keyboard focus on filter tabs and the select "Clear selection" x, 24px hit area for that x
- new `tests/Feature/V14FinalQaTest.php` (4)
Sweep: member (dashboard, notifications, profile, settings, change password, scan, gear item, confirm password), branchadmin + superadmin (roster, QR labels, /admin, join applications / members / branches / gear lists, event edit + gear create, reports), visitor (/, /login); 390/834/1440 light + dark with axe 4.10 + 360 sideways check: 0 console errors, 0 axe serious/critical, 0 sideways scroll. States: live toast, roster seat sheet, admin More sheet (light + dark). Tap/focus script (390 targets, 1440 first 25 tab stops): fixed the items above; accepted the rest (#84). Saved 37 shots in `docs/design/app-redesign-v14/built/s7/`.
Homepage: V14 range (`49802bd^..HEAD`) touches no home/hero views, homepage components or hero/home JS. Shared files only: `x-card`/`x-button` (new `look="app"`, default output unchanged), `app.css` (2 imports, rules unused on the homepage), `tokens.css` (additions only), `theme-toggle`/`theme-script` (circle wipe now also on the homepage toggle: Backlog "Needs owner").
Tests: 2313 (2311 pass, 2 skip). Build OK. Pint OK. Not committed (run brief).
Choices: [[app-redesign-v14-auto-choices]] #79-#85. Parked: homepage wipe question, `x-cover-form`/`x-duty-card` 6px (Backlog).
Next: reviewer, then brain-keeper.

## 2026-12-08 — Reviewer + wrap-up
Changed:
- S7 ticked in [[app-redesign-v14-tasks]].
- `app/Support/AdminNavigation.php`: comment no longer pins Filament internals (reviewer fix, commit ce20b07).
Reviewer (2026-12-08): no blockers. CSRF on nav forms verified. Branch-scoped nav covered by `AdminNavigationUnifiedTest`.
Parked in [[Backlog]]: admin nav per-request query cost; labels print page loads full `app.js` (owner to do one real print preview).
Final checks:
- Tests: 2313 (2311 pass, 2 skip). Pint clean. `npm run build` OK.
- axe: 0 serious/critical and 0 console errors on every V14 page (member, branchadmin, superadmin, visitor `/` and `/login`) at 390/834/1440, light and dark.
- No sideways scroll at 360 on those pages.
- Screens: `docs/design/app-redesign-v14/built/s7/`.

Owner check in the browser:
1. Phone (390): member dashboard, notifications, profile, settings, scan.
2. `/roster` on phone and PC (branch admin or super-admin).
3. `/admin`: overview, one list page, one form, reports.
4. Dark mode on the screens above.
5. QR labels: one real print preview.

Needs owner: see [[Backlog]] "Needs owner: app redesign V14" (homepage circle wipe keep or limit, `x-cover-form` / `x-duty-card` restyle, members empty-search text, event View as details list, `fputcsv` escape, deleting unused nav partials, roster drag-and-drop endpoint).

Next: owner check, answer Needs owner items, merge (owner merges).

## 2026-12-08 — Safe Backlog fixes
- `TrainingResourceTest`: memberB has fixed name 'Member Bravo' (no Faker apostrophe flake).
- `MailMarkdownEscapeTest` flake checked: workers already have own compiled-view folders; no fix needed, cause unknown.
- Profile Name field: autofocus removed; test `tests/Feature/ProfileNoAutofocusTest.php`.
- `DutyReport::csv`: both `fputcsv` calls pass `escape: '\\'` (same output, no PHP 8.4+ deprecation).
Tests: 2314 (2312 pass, 2 skip), pint clean.
