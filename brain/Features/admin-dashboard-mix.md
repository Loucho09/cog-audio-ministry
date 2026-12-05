# Admin dashboard mix (A + B + C)
Status: built 2026-12-03 on `feature/admin-dashboard-mix`, in `qa/full-check`, NOT merged to main (owner merges)
Phase: 7 (post-launch UX; owner prompt `docs/admin-dashboard-prompt.md`, 2026-12-03)
Goal: One admin home where a branch-admin or the super-admin sees everything that needs them, on phone, tablet and PC: number boxes (C), a To do list with one button per thing (A), services this week with fill bars and recent activity (C), the pinned announcement with "Seen by X of Y", and a phone-friendly week board (B).
Users: branch-admin, super-admin (members and guests never see it)

## Screens / routes
- Admin home = `/dashboard` (`dashboard-admin` Blade view, rebuilt). Admins now land here after login instead of the Filament dashboard; members still land on `/dashboard` member view. `/admin` (Filament) stays for list/edit screens. See [[admin-home-blade]].
- Super-admin branch switcher: `?branch=ID`, default "All branches". A branch-admin passing another branch id gets 403.
- PC (lg+): sidebar with words (Overview + to-do badge, Week board, Members, Join applications + count, Announcements, Gear, Training, Reports, "View homepage as visitor"); header "Good morning, [Name] · week dates", h1 "N things need you today", buttons "Add event", "New announcement"; pinned card; 4 number boxes; 2 columns: To do | Services this week + Recent activity; max width ~1160px.
- Tablet (md–lg): icon rail (Overview, Board, Members, News, More); boxes in one row; To do full width; 2 columns: Services | Activity.
- Phone (< md, 360px): "ADMIN · [BRANCH]", "Hi, [Name]", bell; h1; pinned card (Edit / Unpin full width); boxes 2x2; To do; Services; Activity; fixed bottom menu Overview, Board, round "+" (New announcement), Members, More.
- Week board `/roster` (`roster.board`): phone view shows one service at a time (service chips), roles with member or dashed "+ Assign", member picker (search + "Free that day", trained marked), sticky "Copy last week" / "Send to members". Desktop stays a table.

## Data changes
- None. No new table. Recent activity is built from existing timestamps; "Seen by" from the `notifications` table; gear reminder throttle uses the cache.

## Modules / interfaces (approved as recommended, see tasks note)
- `App\Services\AdminOverview` (new, read-only): `branchFor`, `counts`, `servicesThisWeek`, `recentActivity`.
- `AnnouncementPins::seenBy(Announcement): SeenCount` (deepens the pins module).
- `AdminTodo::for(User, ?Branch)` returns one row per actionable thing (application, cover approval, overdue gear) plus grouped rows (empty spots, declined duties, drafts).
- `EquipmentLoanService::remind(User $admin, EquipmentLoan $loan): bool` + `GearReturnReminder` notification.

## Permissions
- branch-admin: own branch only (counts, to-dos, services, activity, pin); another branch id → 403 (home and week board).
- super-admin: all branches or one chosen branch; "All" counts equal the sum of the branches.
- member: no admin home (gets the member view), `/admin` 403/redirect; guest → login.
- Branch scoping only in modules via `visibleTo` / `branchFor`, never in Blade or controllers.

## Rules
- Theme tokens only, `rounded-console`, `font-mono` labels and numbers, 44px targets, light + dark, no sideways scroll, English copy ([[english-default-copy]]). Empty To do: "Nothing needs you right now. Thank you!".
- No new packages.

## Out of scope
- Activity log table. Filament resource changes (list/edit screens stay). Member dashboard.

## Built (2026-12-03)
- `App\Services\AdminOverview` (read-only): `branchFor`, `counts`, `servicesThisWeek`, `recentActivity`. Week seats memoized per request. Decisions: [[admin-home-blade]], [[admin-overview-module]], [[admin-branch-switch-403]], [[admin-red-only-covers]].
- `App\Services\AdminTodo::for(User, ?Branch)`: one row per pending application, claimed cover and overdue loan; grouped rows for empty spots, declined duties and drafts. Decision: [[admin-todo-per-row]].
- `EquipmentLoanService::remind` + `GearReturnReminder` (queued, database + mail) and route `equipment.loans.remind`. Decision: [[gear-remind]].
- `AnnouncementPins::seenBy` / `seenByMany` / `pinnedForBranch`; `AnnouncementPinController` (route `announcements.unpin`). Decision: [[pin-seen-by-notifications]].
- `App\Support\AdminLinks` (shared admin URLs).
- Partials `resources/views/partials/admin-home/*` (PC sidebar, tablet rail, phone bottom menu with More sheet, boxes, To do, services, activity, pinned card).
- Admins land on `/dashboard` after login (`HomeRedirect`); `/admin` stays reachable. Decision: [[admin-home-blade]].
- Week board phone view in `resources/views/roster/board.blade.php` (one service at a time, picker sheet, sticky Copy/Send). Desktop board unchanged. Decision: [[week-board-phone]].
- Other-branch request on the home and the board returns 403. Decision: [[admin-branch-switch-403]].
- Subagent default: [[feature-lead-default]].

Tests: 1723 total, 1722 passed, 1 skipped. Pint clean, `npm run build` OK.

Follow-ups (2026-12-03, overnight): seat chips on PC and tablet no longer use red for empty or declined seats; red is for covers only ([[seat-chip-no-red]], [[admin-red-only-covers]]). `AdminLinks::switcherBranches(User)` now used by the home and the week board controllers. Open items in [[Backlog]] (admin dashboard mix follow-ups 2, 3, 5, 6, 7). Dev preview setup: [[dev-live-preview]]. Status stays done; not merged.

Tasks: [[admin-dashboard-mix-tasks]]
Notes / decisions: [[admin-dashboard]], [[simple-ux-admin-inbox]], [[duty-ux-simple]], [[member-dashboard-b]], [[reports]]
