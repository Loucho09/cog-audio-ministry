# My serving history
Status: built (2026-12-20, branch `claude/serving-history`, uncommitted; owner review pending)
Phase: 7 (post-launch)
Goal: members see how often and where they served; admins see each member's count.
Users: member (own history only), branch-admin (own branch's counts), super-admin (all counts)

## Rules (agreed with the owner)
- Served = a duty of the member with status Accepted on an event that already ended (`ends_at` before now), counted once per event. Declined, Assigned (never answered), SwapRequested and Swapped never count. Guests are not counted.
- The same rule as the milestone thank-yous: `SendServingMilestones` now uses `ServingHistory::servedDuties()` (same query as before, behaviour unchanged).
- "This year" = the event's `starts_at` in the current Asia/Manila calendar year.

## Screens / routes
- My schedule (`/my/duties`), last card "My serving history": "You've served :count times" and ":count this year", then each served service newest first: name, date with day name ("Sun, Dec 6, 2026"), the duty roles joined with ", ", branch. 10 rows, then a "Show more" link (`?served=2` shows 20, no JS). Empty: "Your served duties will show up here after your first service." No new menu item.
- `/admin` → Members: "Served" column (lg and up), sortable, one subquery on the already branch-scoped query (no N+1).

## Data
None (no migration). Uses the existing `duty_assignments (user_id, event_id)` index.

## Code
- Module: `App\Services\ServingHistory` (`servedDuties()`, `withServedCount()`, `totals()`, `history()`).
- `DashboardController::page` ('duties'), `resources/views/partials/member-b/served-history.blade.php`, `UserResource::table()`.
- Copy: `lang/en/serving_history.php`; Tagalog draft `lang/tl/serving_history.php` (every line: TODO owner check).
- Tests: `tests/Feature/ServingHistoryTest.php`.

Out of scope: history of other members for admins (beyond the count), export, per-role stats.
