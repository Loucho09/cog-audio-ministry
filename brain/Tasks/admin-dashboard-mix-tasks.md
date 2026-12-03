# Admin dashboard mix: tasks
Spec: [[admin-dashboard-mix]]. Branch `feature/admin-dashboard-mix`. After each slice: `php artisan test`, `./vendor/bin/pint`, `npm run build`, then commit.

## Interfaces (owner pre-approved "as recommended", 2026-12-03)
`App\Services\AdminOverview` (read-only, injected)
- `branchFor(User $admin, ?int $branchId): ?Branch` — branch-admin → own branch (another id → `AuthorizationException`); super-admin → chosen branch, or null = all branches; non-admin → `AuthorizationException`.
- `counts(User $admin, ?Branch $branch): OverviewCounts` — readonly: `applications` (pending), `emptySpots` (this week, via `DutyRosterService::seatsBetween`), `covers` (claimed, live, need OK), `gearOut` (open loans), `gearOverdue`.
- `servicesThisWeek(User $admin, ?Branch $branch): Collection<ServiceFill>` — per event Mon–Sun (Asia/Manila): event, filled, empty, cover (swap requested), total, board url.
- `recentActivity(User $admin, ?Branch $branch, int $limit = 8): Collection<ActivityItem>` — newest first from existing timestamps: duty responses (`responded_at`, yes / can't), covers (`claimed_at`, `decided_at`), applications (`created_at`), loans (`borrowed_at`, `returned_at`). ActivityItem: at, kind, text, url.

`AnnouncementPins::seenBy(Announcement $a): SeenCount` — `total` = `AnnouncementPosted` notifications for that announcement, `seen` = those with `read_at`. total 0 → UI says "Not sent to members yet".

`AdminTodo::for(User $admin, ?Branch $branch = null): Collection<TodoItem>` — one row per pending application (Review → edit page), per claimed cover (Approve → POST `swaps.approve`), per overdue loan (Remind → POST `equipment.loans.remind`); grouped rows for empty spots (Open board), declined duties (Fill), drafts. Max 5 per kind + "N more" row.

`EquipmentLoanService::remind(User $admin, EquipmentLoan $loan): bool` — policy check (own branch), sends `GearReturnReminder` (database + mail) to the borrower; false if already reminded in the last 24h (cache key). Throws `AuthorizationException`.

## Slices
- [ ] S1: `AdminOverview` + `AnnouncementPins::seenBy` + role tests (branch-admin, super-admin sums, member, guest, other-branch 403).
- [ ] S2: `AdminTodo` per-item rows + `remind()` + notification + route + tests.
- [ ] S3: PC layout (sidebar, header, pinned card w/ Seen by + Edit/Unpin, boxes, To do, services, activity) + admin login lands on `/dashboard` + super-admin switcher.
- [ ] S4: tablet rail + phone layout + bottom menu ("More" sheet).
- [ ] S5: week board phone view (one service at a time, picker, sticky bar) + board 403 for another branch.
- [ ] S6: polish: dark mode, 360px, a11y, empty states, loading states.
- [ ] End: `reviewer`, fixes, `brain-keeper`.
