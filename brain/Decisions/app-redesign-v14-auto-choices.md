# App redesign V14: choices made during the unattended run
Date: 2026-12-07
Status: for owner review
Related: [[app-redesign-v14-mix]], [[app-redesign-v14]], [[app-redesign-v14-tasks]]

The owner asked (2026-12-07) to finish all remaining V14 slices without stopping. Rule: take the recommended option, or the plainest and safest one. Every such choice is listed here. Anything that needs deleting files, a schema change, a new package, or touching auth/roles/permissions is skipped and listed under "Needs owner" in [[Backlog]].

| # | Slice | Choice | Why |
|---|---|---|---|
| 1 | run | Commit after each slice (the owner's brief for this run overrides the "leave uncommitted" rule). Never merge, never push. | Owner brief 2026-12-07. |
| 2 | run | The CLAUDE.md "Brand and content" pointer line is NOT edited. The V14 brief says "ask me before editing CLAUDE.md". Listed as Needs owner. | Plainest and safest: the decision note already records the change. |
| 3 | run | Screenshots + console + 360px sideways-scroll check use a new script `tests/e2e/v14_shots.py` (Python Playwright, already installed; no new package). Shots run with reduced motion so entrances are settled. | Reuses the existing e2e setup from `release_sweep.py`. |
| 4 | run | The "Taste Skill" (`design-taste-frontend`) named in the brief is not installed. Direction is checked against the reference PNGs and the mix decision instead; the `web-design-guidelines` skill runs in final QA. | No new tools without asking. |
| 5 | S2a | "Duties" has no own route: links to `dashboard#duties-heading` (same anchor as the old menu). | No new routes. |
| 6 | S2a | Search and help buttons left out of the top bar: no search feature or help page exists. | A button that does nothing misleads. |
| 7 | S2a | Roster link keeps the existing label "Week board". | Matches tests and admin shell. |
| 8 | S2a | Admin links use the same `canAccessPanel` check as the old nav. | No permission changes. |
| 9 | S2a | Phone user menu is a bottom sheet with a theme row (the rail with the toggle is hidden on phones). | Spec: sheets on phones. |
| 10 | S2a | Unread dot = LIVE red, first count from `LiveNotices::page()` (no extra query). | Same as the bell. |
| 11 | S2a | Old `layouts/navigation.blade.php` and `partials/member-b/menu.blade.php` are unused but kept (no deletes). Needs owner. | No deleting files. |
| 12 | admin nav fix | One source `app/Support/AdminNavigation.php` built from Filament's own navigation (labels, order, icons, visibility, badges unchanged; no permission logic copied). Filament's own nav off (`->navigation(false)`), shared `x-admin-nav` injected with `BODY_START` hook. | Owner bug: 3 different admin menus. |
| 13 | admin nav fix | Main items: Overview, Week board, Join applications, Members, Announcements, Reports; the rest under one "More" in the existing groups (Roster, Gear & Training, Setup). "News"/"Board" names gone. | Same names at every width. |
| 14 | admin nav fix | Phone tabs: Overview, Week board, raised Scan, Alerts, More. The old "+ New announcement" tab is gone (still on the Overview header). | Spec bottom tabs. |
| 15 | admin nav fix | Settings, Log out, "View homepage as visitor" moved to the user menu. | One place for account actions. |
| 16 | admin nav fix | One badge style: solid `button` blue pill, white mono number. Bell keeps the red unread count (same as member pages). | Owner: one badge style. |
| 17 | admin nav fix | Week board link is plain `/roster` (no `?branch=`). Overview badge on Filament pages counts the default scope. | One link per item everywhere. |
| 18 | admin nav fix | Desktop shows the pill nav AND the icon rail (both per spec). | Brief section 4. |
| 19 | S2b | V14 look is opt-in via `look="app"` on `x-card`, `x-button`, `x-skeleton` (+ `interactive` on card for hover lift). Homepage output byte-identical (checked; one test locks it). | `variant` already used for shape/colour; homepage must not change. |
| 20 | S2b | `x-sheet` is a new component; the S2a/admin-nav menus keep their own sheets (tests rely on their markup). Sheet moves to the end of body; forms must sit inside it. | No behaviour change to the menus. |
| 21 | S2b | Page entrance is CSS-only `[data-enter]` (stagger by sibling, cap 8) so content shows if JS fails; count-up animates a hidden copy, screen readers get the fixed number. | Robust + accessible. |
| 22 | S2b | Stat number = heading colour, `tone="primary"` for blue; up-trend `primary-dark` light / `primary` dark (light primary too faint for small text). | Contrast; no green. |
| 23 | S3 | One shared `window.cogThemeWipe(origin, apply)` in `theme-script` (already in every layout head incl. Filament); CSS in one `theme-wipe.css` imported by `app.css` and `admin-skin.css`; active only while `html.theme-wipe` so the page-change fade is untouched. | One copy everywhere. |
| 24 | S3 | Theme save + `theme-saved` event run inside the transition callback (else Filament switches before the snapshot). No wipe support + normal motion keeps the old 450ms tween; reduced motion = instant. | Wipe must show; fallback safe. |
| 25 | S3 | Filament's own theme switcher is no longer rendered (its nav is off); the leftover in unused `filament/mobile-nav.blade.php` is left alone (delete = Needs owner, already listed). | No drive-by edits. |
| 26 | S4a | Stat tiles use only data the page already has (no controller change). Labels "Duties left this month" (only not-ended duties are loaded) and "Waiting for cover" (own SwapRequested duties) instead of the brief's "duties this month" / "pending swaps". **Owner: OK these labels?** | Honest numbers without new queries. |
| 27 | S4a | Next duty card shows date/time/role/status and links to the reply/duties list; the accept/decline/cover forms stay where they were (not duplicated). | No form changes. |
| 28 | S4a | Only one blue hero card (the pinned one); the to-do card is white. "Waiting for cover" tile stays neutral (no orange `warn` tone on stat tile). | One hero; small scope. |
| 29 | S4a | Old `partials/member-b/sidebar.blade.php` no longer used, kept (delete = Needs owner). | No deletes. |
| 30 | S4b | All/Unread tabs filter the rendered page client-side (Alpine; no controller filter exists). Unread = current page (20/page); empty text "No unread notifications here." | No route/controller change. |
| 31 | S4b | Tabs are `aria-pressed` buttons in a labelled group (not a full tablist). Page strings under new `terms.notices_page` (`terms.inbox` is the admin To-do). | Simple keyboard use; no key clash. |
| 32 | S4b | `ProfileTest` old 6px console-card assertion on /notifications replaced by the V14 app card assertion. | V14 decision supersedes the 6px rule for app pages. |
| 33 | S4c | Profile skills chips read `TrainingRecordService::currentSkills()` from the view (same read as the dashboard). | No controller change. |
| 34 | S4c | `x-toggle-row` disabled rows send nothing (no name, no off value), so a disabled email switch never overwrites the stored setting. | Bug-safe. |
| 35 | S4c | Profile has 4 separate forms: no sticky bars (would stack), full-width Save on phone. Settings + change password have sticky save above the tabs. | Plainest. |
| 36 | S4c | Theme/language stay radios in toggle-row style; role chips use `Str::headline` wording; change password keeps the guest centered card. | Not on/off settings; no layout change outside the slice. |
| 37 | S4c | No /change-password screenshot (only renders when a change is forced; demo accounts not touched). Feature test covers it. | Demo accounts are fixed. |
| 38 | S4d | Phone camera edge-to-edge but stops above the bottom tabs; viewfinder = centred 2/3 square (the scan region), corners `signal` while scanning. Torch/Flip pills only when supported (`hasFlash`, >1 camera). | Tabs stay usable; no fake controls. |
| 39 | S4d | Items have no photo field: icon by category (mic, headphones, cable/power, else mixer). | No schema change. |
| 40 | S4d | No "Report problem" route exists: that action is the existing "Damaged" return tile (LIVE red); "Missing a part" warn orange; "Good" solid blue. Free item shows Borrow only. | Only real actions. |
| 41 | S4d | Return-state (tiles) screenshot not taken: borrowing in the browser would change demo data. Feature test covers it. | Demo data untouched. |
| 42 | S4e | Confirm-password and verify-email keep the login card (guest layout `rounded-console`), V14 only inside the card (pill buttons, inner intro box, password show/hide). Changing the guest layout would change login/register/reset too. | Brief: "same auth card style as login". |
| 43 | S4e | No /verify-email screenshot: demo accounts are verified (redirect); feature test with an unverified user covers it. | Demo accounts untouched. |
| 44 | S5a | One app card per service column in week order (not regrouped by day) so existing board markup/tests stay. Tags: red = cover waiting, orange = open seats, full = blue count only; no `signal` "next" marker (would need new wording). | Reuse existing wording. |
| 45 | S5a | No drag-and-drop: eligible members are computed per seat by the server (`?pick=`), so DnD needs a new endpoint. Click/tap assign unchanged. | No route/controller changes. |
| 46 | S5a | Seat picker is an `x-sheet` (bottom sheet on phone, dialog from 640px) opened by `?pick=`; same assign/guest forms. First focus on the spot line so the phone keyboard doesn't cover the list. | Spec: sheet on phone. |
| 47 | S5b | Labels: new screen-only toolbar card (count, h1 "Gear stickers", hint "Print on A4 paper at 100% scale, then cut along the dashed lines.", Print pill, Back pill); paper preview stays white in dark mode (looks like the printed sheet). Original print style block + label markup byte-identical; old `.bar` rules left in it. **Owner: check the hint wording.** | Print must not change. |
| 48 | S5b | `tailwind.admin-home.config.js` content now includes card, button and labels views (the page loads admin CSS, not app.css). | Classes must be built. |
| 49 | S6a | `->sidebarCollapsibleOnDesktop()` (named in the brief) is not used: Filament's sidebar and top bar stay off. The shared `x-admin-nav` already is the pill top bar + 64px icon rail (labels as tooltips; PC also has the pill nav). Turning Filament's sidebar back on would make a second admin menu (the owner's bug fixed in 90aefc4). Rail stays icon-only (no expand toggle): labels already show in the pill nav and tooltips. | One admin menu everywhere. |
| 50 | S6a | Skin tokens in one place, `admin-skin.css` section 1: `--cog-radius` (card 16px), `--cog-radius-inner` (12px), `--cog-radius-pill`, `--cog-shadow`, `--cog-shadow-lift`, `--cog-shadow-none`, `--cog-scrim`, all read from `tokens.css`. Duplicate radius block in section 16 removed; no hex left in the file (also not in comments). Header comment rewritten for V14 (the old "no shadows, 6px" text was stale). | One source; "no hex outside tokens.css". |
| 51 | S6a | Shell-level floating layers: Filament menus, dialogs and toasts get `--shadow-lift`; the dialog backdrop uses the same `console`/40 scrim as the app sheets. Page content (Overview, lists, forms, Reports) is left for S6b-S6e. | Shell only; S6a scope. |
| 52 | S6b | Overview keeps the design-lock content and order (header, switcher, pin, CH 01-04, To do, Services, Recent activity, Duty replies) and all wording; only the look changes: 16px cards + soft shadow, pill tags/buttons/branch chips, round-ended seat bars. | Design lock content rules stay ([[app-redesign-v14-mix]]). |
| 53 | S6b | The pinned announcement is the page's one solid `button`-blue hero (same as the member home pin, #28); Edit = white pill (main action), Unpin = white outline pill. | One hero per page; consistent with members. |
| 54 | S6b | CH 01-04 boxes keep their own markup (short/long labels per size) in the `x-stat-tile` look instead of the component: big mono number with sr-only real value + count-up copy, whole tile is the link with desktop hover lift. CH 02 stays `warn` when above 0. | `x-stat-tile` has one label and is not a link. |
| 55 | S6b | Super-admin branch chips: active chip looks like the active admin nav pill (`bg-text text-background`), not light blue. | One "current" style across the admin. |
| 56 | S6b | Entrance + lift CSS moved from `app.css` to a shared `resources/css/app-motion.css` (imported by `app.css` and `admin-skin.css`, same pattern as `theme-wipe.css`); count-up in Filament via a small new Vite entry `resources/js/admin-motion.js` (reuses `app-motion.js`) loaded in `filament/head`. No new packages. | Filament does not load app.js/app.css; one copy of the motion. |
| 57 | S6b | Live pop-up toasts (`components/live-notices`, every page) still use 6px corners: shared component, left for S7 polish. | S6b scope is the Overview only. |
