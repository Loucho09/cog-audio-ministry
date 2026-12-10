# Accounts redesign (Clean Platinum)
Status: built, waiting for the owner's check and merge (all 7 slices built 2026-12-11 on `feature/accounts-platinum`, each reviewed, no blocking findings). Push and merge are pending (the owner merges). Owner checks in the browser and on a phone are pending.
Phase: 7 (post-launch UX)
Goal: Admin and member pages use the homepage's Platinum colors and the owner's picked parts, so the app looks like one product with the homepage.
Users: member | branch-admin | super-admin
Target design: `docs/design/accounts-platinum/FINAL.md` (the 18 picks and the demo link). Choices made on the way: [[accounts-platinum-look]].
Tests: full suite 2,869 run, 2,867 passed, 2 skipped, 0 failed (2026-12-11).

## How it was built
- Public look: `resources/css/account.css` holds the Platinum palette (`admin-platinum`), `admin-menu`, `admin-head`, `admin-overview`. It loads only on signed-in pages.
- Member pages: `member-home.css`, `account-pages.css`.
- Filament pages: `filament/admin-lists`, `admin-forms`, `admin-reports`, loaded through `admin-skin.css`.
- Blade parts: `components/member-nav`, `admin-nav`, `nav-tools`, `account-page`, `flash`, `field`, `save`, `pager`.
- PHP helpers: `app/Filament/Support` (Ring, NameColumn, PhotoColumn, StatusLook, EmptyText); `app/Support/PageNumber`, `DutyDay`, `Initials`.
- Public `app.css` went from 171 kB to 140 kB.
- Open follow-ups and dead files: [[Backlog]] (section "Accounts redesign follow-ups").

## Screens / routes
- v1, admin: Overview (`/admin`), Join applications, Members, Announcements, Reports, Events, Duty roles, Covers & swaps, Gear, Training, Skills, Branches, Services, Gallery, Team, and their create / edit forms.
- v2, members: home, duties, gear, alerts, profile.
- Week board (`/roster`): page content unchanged. It shares the admin menu, so its menu changes with the rest.

## Data changes
None. No new routes, packages, roles or permissions.

## How it fits the current code
- Colors, corners and shadows: the skin tokens in section 1 of `resources/css/filament/admin-skin.css`. Scope the Platinum values to the account pages; `tokens.css` is shared with other public pages.
- Menu, More pop-up and phone bar: `components/admin-nav` (one component for `/admin`, `/roster` and the admin `/dashboard`). Items keep coming from `AdminNavigation`, so permissions do not move.
- Overview: `partials/admin-home/*`, same data, new arrangement.
- List pages and forms: Filament's own tables and forms, restyled in `admin-skin.css`. No Filament theme package ([[admin-panel-skin-no-tailwind4]]).
- Big number: new in the page header. On a list page it is the number of rows the list shows now (current tab, filters and search), from the table's own scoped query. On Overview it is the number of things to do. Form pages have no number.

## Permissions
Unchanged. The big number must use the scoped query, so a branch admin never sees another branch's count (needs a test).

## Changes to earlier decisions (recorded when the build is approved)
- Replaces the admin home design lock (`docs/design/admin-dashboard/reference/DESIGN-LOCK.md`) and the console look on account pages.
- "Needs action" changes from orange to dark outline plus icon and word. The homepage palette has no orange.
- Line only cards have no fill: text contrast must be checked on the Platinum background, light and dark.

## Out of scope
Week board content, homepage, login and other auth pages, emails, new features, copy changes.

## Done when
- Matches the demo at 360, 768, 834 and 1280px, light and dark.
- In each row, cards are the same height and buttons are the same size. Touch targets are 44px on phone and tablet.
- Existing tests pass. Tests that check the old look are updated, not deleted.

Tasks: [[accounts-platinum-tasks]]
Notes / decisions: [[clean-platinum-theme]], [[admin-panel-skin-no-tailwind4]]
