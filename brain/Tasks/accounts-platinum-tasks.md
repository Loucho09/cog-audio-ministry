# Accounts redesign: tasks
Spec: [[accounts-platinum]]. One slice at a time. Each stays uncommitted until the owner checks it.
Status (2026-12-11): all 7 slices built and reviewed on `feature/accounts-platinum`. Merged to main (PR 7). Owner check still open.

## v1: admin pages
- [x] S1 Colors, buttons, status words, form boxes (`admin-skin.css`, `AdminPanelProvider` colors, skin test)
- [x] S2 Menu: white pill bar, icon box pop-up, phone bar with the big + (`admin-nav`, nav tests; check `/roster` too)
  - Built 2026-12-10, waiting for the owner's check. The left icon rail is gone; its theme switch is in the account menu. The bottom bar is used below 1024px. The + lists only what the admin may create, plus Scan gear.
  - Dead files to delete when the owner agrees: `partials/admin-home/` rail, bottom-menu, more, sidebar; `filament/` mobile-nav, brand-where, sidebar-footer. (Listed in [[Backlog]], accounts redesign follow-ups.)
- [x] S3 Page title with the big number (`page-kicker`, scoped count, test that a branch admin sees only their own count)
  - Built 2026-12-10. Number: `App\Support\PageNumber`; look: `resources/css/admin-head.css`. Reports shows the duties in the period. Create, edit and view pages have no number.
- [x] S4 Overview: mixed boxes, number boxes, faders (`partials/admin-home`)
  - Built 2026-12-10. Look: `resources/css/admin-overview.css`; palette shared by `/admin` and the admin `/dashboard`: `resources/css/admin-platinum.css`. The blue pinned banner is now a line card at the bottom.
  - ~~Before launch: these two files load on every public page through `app.css`. Consider loading them only on admin pages.~~ **Solved in S7:** the two files now sit in `account.css`, which loads only on signed-in pages.
- [x] S5 Lists, filters, forms, empty pages, gallery and team photos, Reports; then check every admin page
  - Built 2026-12-11, reviewed, full tests pass. Look: `resources/css/filament/admin-lists.css`, `admin-forms.css`, `admin-reports.css`; shared parts: `app/Filament/Support` (Ring, NameColumn, PhotoColumn, StatusLook, EmptyText).
  - Small, for later: Join applications asks the database once per pending row whether the email has an account (it did before too). Look the emails up in one query. (In [[Backlog]].)

## v2: member pages
- [x] S6 Member home and menu (`partials/member-b`)
  - Built 2026-12-11, reviewed. Menu: `components/member-nav`; home look: `resources/css/member-home.css`. There is no separate Duties page: the menu opens the duties part of the home.
- [x] S7 Member duties, gear, alerts and profile
  - Built 2026-12-11, reviewed. Look: `resources/css/account-pages.css`. Admins get the admin menu on profile, settings, alerts and scan. Save messages stay at the top.

## Owner check and merge
- [ ] Owner check in the browser (360, 768, 834, 1280px; light and dark) and on a phone
- [x] Push and merge (owner, PR 7, 2026-12-11)

After S5 and S7: `reviewer`, full tests, Pint, brain notes. Done 2026-12-11: full suite 2,869 run, 2,867 passed, 2 skipped, 0 failed. Decisions: [[accounts-platinum-look]].
