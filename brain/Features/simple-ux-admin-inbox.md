# Simple UX Phase 3: Admin home "What needs you today?"
Status: done 2026-12-01 (branch `feature/simple-ux-admin-inbox`; plan auto-approved under autonomous run mode 2026-12-01)
Phase: Simple UX v3 (see [[simple-ux]]); Phase 6 follow-up
Goal: a branch-admin or super-admin opens `/dashboard` and sees first a short inbox: one card per kind of work, with a count and ONE main button. Nothing waiting shows "Nothing needs you right now. Salamat!".
Users: branch-admin (own branch), super-admin (all branches). Members never see it.
Rules: [[simple-ux-principles]] · Words: [[Glossary]] · Kit: [[simple-ux-kit]], [[tailwind-literal-class-names]] · Pattern: [[simple-ux-member-home]]

## Where it lives (decision, auto-approved under autonomous run mode 2026-12-01)
The admin landing is already `/dashboard` (view `dashboard-admin`, see [[admin-dashboard]]). The inbox is a new top section there, built by a new partial. No new route, no new auth rule: `DashboardController` already branches on `isAdminRole()`; members get the member view and cannot reach admin data. The older "Needs attention", open slots, waiting and snapshot cards stay below, unchanged (their cleanup belongs to Phase 4). Buttons link to the existing Filament resources (index pages; Phase 4 moves duty work to Blade).

## Proposed interface (deep module)
`App\Services\AdminTodo`
```php
public function for(User $admin): Collection   // Collection<int, App\Support\TodoItem>, already ordered, zero-count kinds omitted
```
Reuses `TodoItem` (no change). Returns an empty collection for a non-admin or a branch-less branch-admin (fail closed).
Kinds, in order (tone `needs-you` unless noted):
1. `join-requests`: pending join requests ("People who want to join"). Button: Review requests.
2. `cover-approvals`: swaps waiting for admin OK (`SwapStatus::Claimed`, event not started). Button: Approve covers.
3. `declined-duties`: short seats (event + role, counted once each, not per declined row) that a member declined, in the next 14 days. Button: Fill the spots.
4. `empty-spots`: short seats in the same 14 days that nobody declined (slot quantity minus active non-admin assignments, minus the declined seats above, never below 0). Choice (reviewer 2026-12-01): both cards use the same window and no seat shows on both. Button: See empty spots.
5. `gear-overdue`: open loans past due. Button: See gear.
6. `announcement-drafts` (tone `waiting`): unposted drafts (`publish_at` null). Button: Finish drafts.
`meta`: branch name for a branch-admin; "All branches" for super-admin.
- Scoping: every count starts from the model's `visibleTo($admin)` scope (BelongsToBranch trait, `JoinApplication` override). No `where('branch_id')` in the module. Super-admin sees all; branch-admin sees own branch only. Announcement `visibleTo` returns own-branch rows only (all-branch posts belong to the super-admin).
- Errors: none thrown. Seam: none added (one implementation).
- Callers: `DashboardController` and Blade only.

## Data changes
None.

## Permissions
No new rules. The module reads through `visibleTo`; buttons hit Filament resources, which keep their own policies. A member sees the member view, never the inbox.

## Tests (Pest, public interface and page)
`tests/Feature/SimpleUx/AdminTodoTest.php`, `tests/Feature/SimpleUx/AdminHomeTest.php`.

## Out of scope
Duty work in Blade (Phase 4); restyling the older admin dashboard cards; per-branch breakdown cards for super-admin (one aggregated card per kind); scheduled announcements (they need nothing from the admin).

## Changed 2026-12-03
The To do list now shows one row per item (pending application, claimed cover, overdue loan), see [[admin-todo-per-row]]. The admin home is now the Blade page with the new layouts, see [[admin-dashboard-mix]]. Week board phone view and the other-branch 403 are in the same change ([[week-board-phone]], [[admin-branch-switch-403]]).

## Tasks: [[simple-ux-admin-inbox-tasks]]
