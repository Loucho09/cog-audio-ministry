# Simple UX Phase 2: Member home "What do I need to do?"
Status: done 2026-12-01 (branch `feature/simple-ux-member-home`; plan auto-approved under autonomous run mode 2026-12-01)
Phase: Simple UX v2 (see [[simple-ux]]); Phase 6 follow-up
Goal: a member opens the dashboard and sees, first, a short list of things to do now, each with ONE main button. Nothing to do shows "You're all set. Salamat!".
Users: member (admins have their own dashboard, Phase 3)
Rules: [[simple-ux-principles]] · Words: [[Glossary]] · Kit: [[simple-ux-kit]], [[tailwind-literal-class-names]]

## Screens / routes
- `GET /dashboard` (existing, member view only). New top section "What do I need to do?" built from `<x-action-card>` + `<x-status-pill>`. Existing sections stay below (announcements, borrowed gear, duties, training, covers, availability, services, branch).
- No new routes. Buttons use existing routes: `duties.accept` (POST), `swaps.*`, `notifications.read` (POST, marks read), `equipment.scan` (GET).
- Dashboard cards move from `rounded-2xl` / `rounded-xl` to `rounded-console` (Backlog item, done in the view slice). Brand-only tones, no green/amber.

## Proposed interface (deep module)
`App\Services\MemberTodo` (constructor-injected `EquipmentLoanService`).
```php
public function for(User $member): Collection   // Collection<int, App\Support\TodoItem>, already ordered
```
`App\Support\TodoItem` (readonly value object): `kind` (string key), `title`, `hint` (?string), `tone` (`needs-you|waiting|done|info`), `status` (pill word), `meta` (?string, mono line), `actionLabel`, `actionUrl`, `actionMethod` (`get|post`), `secondaryLabel` / `secondaryUrl` (nullable), `key` (stable id for tests/DOM).
- Order: by tone (Needs you, Waiting, Done, Info), then in this fixed order inside a tone: duty replies (by event date), gear (soonest due first), cover requests, swap results, announcements, next duty. Tones: duty reply, overdue gear, cover requests = Needs you; gear on time = Waiting; swap approved = Done, claimed = Waiting, not approved = Info; announcement = Info; next duty = Done.
- Items: (1) duty waiting for reply (`DutyStatus::Assigned`, event not started) with main button Accept (POST) and secondary link "Other choices" to the duty list below; (2) cover request: one card "N duties need cover" when swaps in own branch are claimable by the member (same rules as the existing list: not own offer, no time overlap with an active duty, not on a day they can't serve); (3) swap result: unread `DutySwapUpdated` database notification (approved / not approved / claimed) with button "Got it"; (4) unread announcement: unread `AnnouncementPosted` notification whose announcement is still live and visible to the member's branch; button "Got it"; (5) gear due back: each open loan, overdue = Needs you, otherwise Waiting; button Bring back; (6) next duty: accepted duty starting within 48 hours, Done tone.
- "Unread" decision: use the existing database notifications `read_at` (no schema change). "Got it" posts to the existing `notifications.read` route, which marks it read and returns to the dashboard.
- Errors: none thrown for normal data. A member with no branch gets only duty, gear and notification items (no cover requests, no branch announcements beyond all-branch).
- Seam: none added (no second adapter). Callers: `DashboardController` and Blade only; they never filter or order items themselves.
- Scoping: duties, loans, notifications are the member's own rows. Cover requests use `DutySwap::claimableBy` (own `branch_id`). Announcements use `Announcement::forMember` (own branch + all-branch). Another member's or another branch's data never appears.

## Data changes
None.

## Permissions
No new authorization rules. Every card's button hits an already-authorized route (policies unchanged). The module only reads data of the member passed in; the controller passes `$request->user()`.

## Tests (Pest, public interface only)
`tests/Feature/SimpleUx/MemberTodoTest.php`: each item kind, ordering, empty list, other member's rows ignored, other branch swap/announcement ignored, read notifications ignored, expired announcement ignored, member with no branch. `tests/Feature/SimpleUx/MemberHomeTest.php`: dashboard renders heading, empty state, a card with one main button, no `rounded-2xl`, guests redirected.

## Out of scope
Admin to-do inbox (Phase 3); duty card redesign (Phase 4); replacing the lower dashboard sections; push/SMS; marking announcements read on view.

## Tasks: [[simple-ux-member-home-tasks]]
