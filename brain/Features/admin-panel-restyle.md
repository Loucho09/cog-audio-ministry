# Admin panel restyle
Status: done (v1 built, reviewed; owner check + merge pending). v2 (per-screen restyle, 2026-12-04): built, awaiting owner review + reviewer fixes, see "v2" below. Built and reviewed 2026-12-04 on `feature/admin-panel-restyle` (branched from `feature/account-settings`), uncommitted, NOT merged.
Phase: 7 (post-launch UX; owner request 2026-12-03, branch `feature/admin-panel-restyle`)
Goal: `/admin` (Filament) looks like the new admin home at `/dashboard` (console style, brand tokens, light + navy dark), and the `/admin` home page shows the same overview as [[admin-dashboard-mix]], built from the same module and partials.
Users: branch-admin, super-admin (members and guests never see `/admin`)

## Scope (owner decisions 2026-12-03)
- v1 = whole-panel skin (sidebar, top bar, colors, fonts, flat 1px-border cards, `rounded-console` 6px, tables, forms, buttons, light + navy dark) + the `/admin` home page.
- v2 = per-screen tweaks (resource list/edit layouts, Reports page, login page details).

## Screens / routes
- `/admin` home: Filament page `App\Filament\Pages\Overview` (replaces `Filament\Pages\Dashboard` in the panel). Same blocks as `/dashboard` admin: header, branch switcher (super-admin, `?branch=ID`), pinned, number boxes, To do, Services this week, Recent activity, Borrowed gear. No own sidebar/rail/bottom menu: Filament's navigation is the chrome.
- Every other `/admin` screen: unchanged markup, new skin.

## Design note
Tokens only (`background`, `surface`, `text`, `body`, `muted`, `border`, `primary`, `button`, `signal`), values from the shared token file, never hex in the skin. Flat cards: `surface`, 1px `border`, 6px radius, no shadows, no rings-as-glow. Labels, nav group titles, table headers, badges, times = JetBrains Mono `.t-label` style (uppercase, tracked, small). Text = Schibsted Grotesk. Active nav item = `signal` 2px left bar (LED), not a filled pill. Primary buttons = `button` fill, white text. Danger stays Filament's red (admin only, never homepage). Tap targets 44px on touch (`pointer: coarse`).

```
PC 1280+ (light: background page, surface sidebar | dark: navy page, slate-900 sidebar)
+--------------+-------------------------------------------------------+
| COG AUDIO    | [search]                 View site  [bell] [avatar]  |  top bar: surface, 1px bottom border
| ADMIN · DASMA|-------------------------------------------------------|
|              | Good morning, Name · Dec 1 – Dec 7                     |
| | Overview 3 | 3 things need you today      [Add event][New announ.] |
|   Week board | [All][Dasma][Trece][Silang][Jabez]   (super-admin only)|
| PEOPLE       | [ pinned announcement  Seen by 12 of 30   Edit Unpin ] |
|   Members    | [BOX][BOX][BOX][BOX]  mono numbers                     |
|   Join apps 2| +-- To do ---------------+ +-- Services this week --+  |
| DUTY         | | row  [one button]      | | fill bars              |  |
| GEAR ...     | +------------------------+ +-- Recent activity -----+  |
+--------------+-------------------------------------------------------+
Tablet 768: Filament collapses sidebar to icons (sidebarCollapsibleOnDesktop) or drawer;
  boxes 4 in a row, To do full width, Services | Activity two columns.
Phone 360: top bar = [menu] COG AUDIO  [bell][avatar]; sidebar is a drawer;
  one column: header, switcher (scrolls sideways), pinned, boxes 2x2, To do, Services, Activity.
  No bottom menu inside /admin (Filament drawer is the nav); /dashboard keeps its bottom menu.
```
States: empty (each partial already has its own "nothing to do" copy), branch-admin with no branch (existing notice), loading (Livewire page load, Filament's own), error (403 for wrong branch; member redirected to `/dashboard` with "That area is for admins.").

## Interface / seam
- New `App\Services\AdminHome::for(User $admin, ?int $branchId, Closure $homeUrl): array` (view data for the overview). Moves the gathering now in `DashboardController::adminHome` so `/dashboard` and `/admin` share it. Calls `AdminOverview`, `AdminTodo`, `AnnouncementPins`, `EquipmentLoanService`, `AdminLinks` (no new rules). `$homeUrl(?int $branchId): string` builds switcher links (route `dashboard` vs the Filament page URL). Throws `AuthorizationException` (non-admin, other branch) and `ModelNotFoundException` (unknown branch), same as `AdminOverview::branchFor`.
- Blade: content column of `dashboard-admin` moves to `partials/admin-home/main.blade.php`; both `dashboard-admin` and `filament/pages/overview` include it.
- Branch scoping stays in `AdminOverview` / `visibleTo` scopes; the Filament page adds none.

## Styling seam (no new packages)
- Filament 5.12.3 ships Tailwind v4 CSS; the app uses Tailwind v3.4. Filament's official custom theme (`make:filament-theme`) needs `tailwindcss@4` + `@tailwindcss/vite` (new NPM packages, clashes with v3). Not used.
- Instead: (1) `AdminPanelProvider` `->colors()` (primary #0284C7, gray Slate), `->font()` / `->monoFont()` with `LocalFontProvider` (self-hosted woff2); (2) a plain CSS skin `resources/css/filament/admin-skin.css` (Vite input, loaded with a `STYLES_AFTER` render hook) that overrides Filament CSS variables first, `.fi-*` classes second; (3) a scoped Tailwind v3 bundle `resources/css/filament/admin-home.css` (`@config` to `tailwind.admin-home.config.js`: content = admin-home partials, no preflight, `important: '.cog-admin-home'`) loaded only on the Overview page so the shared partials render inside Filament.
- Tokens move from `app.css` into `resources/css/tokens.css`, imported by `app.css` and the skin (one source of truth).
- Dark mode: both use the `dark` class on `<html>`, but Filament stores its mode in `localStorage['filament:theme:mode']` and the site in `localStorage.theme` (+ account setting). `filament/head.blade.php` runs the site theme script and copies the site choice into Filament's key before Filament's script; a change with Filament's own switcher is copied back to `theme` (browser only, not saved to the account; v2).

## Data changes
None.

## Permissions
- branch-admin: own branch only; `?branch=other` → 403. super-admin: all branches + switcher. member: redirected to `/dashboard` with the admins-only note (existing `RedirectNonAdminsFromPanel`); Livewire/JSON → 403. guest: Filament login redirect.

## Out of scope
- Per-screen layout changes (v2), Filament login page redesign (gets the skin only), new widgets, Tailwind v4 upgrade.

## Owner answers (2026-12-03)
1. Admins now land on `/admin` after login (`HomeRedirect::url`); `/dashboard` stays reachable for admins and shows the same overview.
2. All existing Filament home widgets stay, below the overview (same visibility rules).
3. Members opening `/admin` keep the friendly redirect to `/dashboard` ("That area is for admins.").

## v2 / follow-ups
- Overview header avatar and the Filament user-menu avatar both show on `/admin` (duplicate); "View site as visitor" card + top-bar button too.
- Theme picked with Filament's switcher is not saved to the account (site toggle is).
- `x-loading-label` buttons on `/admin` have no busy spinner (submit-guard.js is not loaded in the panel); forms still work.
- Tablet 768: Filament shows the sidebar as a drawer below 1024px (no icon rail).
- Filament status badges keep Filament's success green in tables (admin only).
- Recheck the skin after every Filament update (skin overrides Filament CSS variables and `.fi-*` classes; can break silently).
- Homepage visual check in both themes after the tokens move to `resources/css/tokens.css`.

## Reviewer (2026-12-04)
- No must-fix. Should-fix fixed: `?branch=` cast safely, Livewire 403 test added, PRODUCTION-CHECKLIST build line.
- Parked items are in [[Backlog]] (section "Parked from admin-panel-restyle review").

## Menu regroup (2026-12-04, commit 245bf7e, branch `feature/admin-panel-restyle`, not merged)
Owner-specified menu. Labels, groups and order only; no route, table or permission changes.
- No group: Overview, Week board (`/roster`), Join applications (count badge), Members, Announcements, Reports.
- Roster (expanded): Events, Duty roles, Covers & swaps (renamed from "Swaps", count badge).
- Gear & Training (expanded): Gear, Training, Skills (moved out of Setup).
- Setup (collapsed by default, last): Branches (super-admin only), Services, Gallery, Team.
- Group order and collapsed state are defined once in `AdminPanelProvider` via `NavigationGroup::make()`. Resources and pages set `navigationGroup` / `navigationSort` only. Filament remembers per browser if a user opens Setup.
- `/admin` home sidebar (`partials/admin-home/sidebar.blade.php`) keeps its 8 locked-design links. The phone "More" sheet (`more.blade.php`) uses the same names.
- Tablet rail keeps "News" (76px rail item, 11px text; "Announcements" would clip or wrap). See [[admin-menu-news-on-rail]].
- Logo: `brandLogoHeight` 3rem (48px, was 40px; script "Audio" was too small). CSS rule in `resources/css/filament/admin-skin.css` stops squeeze and crop.
- Test: `tests/Feature/Admin/AdminMenuTest.php` (4 tests: order per role, branch-admin has no Branches, no duplicates and only Setup collapsed, rendered label order, guests and members kept out).
- Full suite: 1832 tests, 1831 passed, 1 skipped, 0 failed (6890 assertions). Pint clean.
- Screenshots: `docs/design/admin-dashboard/reference/built-sidebar-{super-admin,branch-admin}-{1440,390}.png` (taken on `/admin/events` with Setup opened).
- Pending: owner visual check; merge (owner decides).

## v2: per-screen restyle (S1-S7), 2026-12-04
Status: built, awaiting owner review + reviewer fixes. Report: [[admin-restyle-v2]] (source of truth, includes the Summary).
Commits on `feature/admin-panel-restyle`: e42078b (S1), 9995c54 (S2), ffeaa92 (S3), 2f85c6b (S4), 70b4a05 (S5), 3217aa1 (S6), 64382ed (S7). Full suite 1884 passed, 1 skipped. Pint clean.

### Slices
- S1 shared chrome: PC sidebar (220px, plain text menu, light-blue active box, count chip), tablet 96px icon rail, phone bottom bar + "More" sheet (full menu, appearance, settings, log out), page frame (mono kicker, bold title). Tables become stacked cards below 640px.
- S2 Members, Join applications: one outline row button, Approve / Reject in the ⋮ menu, one filled primary per header, mono dates, empty states.
- S3 Announcements, Reports: outline "Edit" row button, one status tag cell, Reports rebuilt with `CH 01`-style total boxes and per-card "Download CSV". Central fix: Filters "0" chip hidden, empty toolbar band hidden.
- S4 Events, Duty roles, Covers & swaps, Week board: one filled "New event", mono "Starts", spots pill, Covers & swaps list with status pills (no filled buttons), week board orange "spots empty" tag, covers card flat, service fill bars.
- S5 Gear, Training, Skills: status pills (Overdue and Being fixed = dark red), "Borrowed by" with mono due line, level pills, Skills buttons per role.
- S6 Branches, Services, Gallery, Team: one filled header button each, mono readouts, 48px thumbnails, Published / Pending and Featured / Full-time pills, shared rows get "View" or greyed "Edit".
- S7 create / edit forms: flat section cards, bold headings, labels on top, outline Delete, Save as the one filled button, sticky Save band on phone, sentence-case titles, plain-English labels, Gear loan history and Event assignments restyled.

### Screenshots
`docs/design/admin-dashboard/reference/built-<page>-{1440,834,390}.png`, each also `-dark`. Pages: `desktop`, `tablet`, `phone` (admin home), `dashboard-admin` / `dashboard-super`, `roster-admin` / `roster-super`, `sidebar-branch-admin` / `sidebar-super-admin`, `members`, `join-applications`, `member-edit`, `announcements`, `announcement-create`, `reports`, `events`, `event-create`, `event-edit`, `duty-roles`, `covers-swaps`, `week-board`, `gear`, `gear-edit`, `training`, `skills`, `branches`, `branch-edit`, `services`, `service-edit`, `gallery`, `gallery-create`, `team`. Team shots show the empty state (no demo team members).

### Remaining mismatches
- Phone lists show Filament's "Sort by" row and row checkboxes (bulk actions).
- No view pages for most resources; rows open the edit form.
- PC sidebar user menu (avatar + name, theme, log out) sits under "View homepage as visitor".
- Week board keeps older chip colours (red for empty spots and cover readouts) and its card grid.
- No "Seen by X of Y" on announcement rows (only on the admin home pinned card).
- No form screens in the design lock; forms follow its card, button and type rules.
- Repeater rows keep the red trash icon and reorder handle.
- Members role dropdown shows raw role names (`member`, `branch-admin`, `super-admin`).
- Team screenshots are empty (no demo team members).
- Stacked phone cards start below 640px, not 768px.

## Open decisions (owner)
All items below are PENDING. None is decided. The current build is listed for each.
1. PENDING: orange vs grey "needs action" pills. Build uses orange (`warning`). If approved, supersedes the grey "Waiting" in [[simple-ux-principles]].
2. PENDING: week board "red only for covers" ([[admin-red-only-covers]]) vs the design-lock orange. Build keeps red chips.
3. PENDING: Draft announcements orange or grey (build: orange). Services "Ended" grey (build: grey).
4. PENDING: training level colours (build: Still learning grey, Can do with help orange) and "Being fixed" gear in dark red.
5. PENDING: branch-admin substitute filled buttons: "Review join applications" on Members, "Add training" on Skills.
6. PENDING: row button words "Open" / "Review" and sentence-case titles.
7. PENDING: dropping the year on event dates and the time on loan history dates.
8. PENDING: sticky Save band on phone (build: on).
9. PENDING: plain-English label renames (Body to Message, Slug to Web address name, Alt text to Photo description, and the others listed in the S7 section of [[admin-restyle-v2]]).
10. PENDING: Reports with no filled header button (downloads stay per card).
11. PENDING: shared rows: Gallery "View" for branch admins; Team greyed "Edit" with tooltip.
12. PENDING: keep the `ServiceResource::shortScheduleLabel()` helper (short mono "When" readout; edit page keeps the long label).
13. PENDING: delete the unused `resources/views/filament/preview-site-link.blade.php` and the leftover `tests/Feature/Admin/TmpProbeTest.php`. Deleting needs owner OK.

Other owner questions (PC sidebar user menu, branch-admin Members header, raw role names) are in the "Needs owner (combined)" list of [[admin-restyle-v2]].

Tasks: [[admin-panel-restyle-tasks]]
Notes / decisions: [[admin-panel-skin-no-tailwind4]] (skin without a Filament theme package), [[admins-land-on-admin]] (supersedes the landing part of [[admin-home-blade]]), [[filament-widget-styling]] (updated), [[admin-dashboard-mix]], [[admin-home-design-lock]] (design lock 2026-12-04)
