# Duty response alerts and private member messages
Status: built and reviewed 2026-12-04 on `feature/duty-response-alerts`, committed (ed6e3d6), in `qa/full-check`, NOT merged to main (owner merges); owner browser check pending. Suite 1953 (1952 pass, 1 skip), pint clean, build ok. Reviewer: no blockers; 4 should-fix and 2 nits fixed with tests.
Phase: post-v1 (after release/v1; builds on Phase 5 notifications and the member/admin homes)
Goal: A member never misses a new duty, the admins always know who accepted, said "I can't", or has not answered yet, and an admin can send one member a private pinned message.
Users: member | branch-admin | super-admin

## What already exists (do not rebuild)
- `DutyRosterService::assign()` sends `DutyAssigned` (in-app + email) to the member.
- `DutyRosterService::respond()` sends `DutyDeclined` to the branch admins on "I can't".
- Bell with a red unread-count badge (`x-notification-bell`); items show relative time (`x-notification-item`).
- Admin home lists waiting duties (`AdminTodo` / `AdminOverview`).
- Pinned announcements: one pin per scope (branch or all branches), `AnnouncementPins`.

## Owner answers (2026-12-04)
1. Time: show the exact sent time ("Sent Dec 4, 3:15 PM") plus the duty date/time in bold on duty notifications.
2. No answer: no new timer. The admin home shows "No answer yet" duties with the member's email and a "Send message" button.
3. Private message: an announcement for one member (nullable `recipient_id`), pinned on that member's dashboard only, bell + email, stays until "Got it" or the admin unpins it.

## Screens / routes
- Member: bell + notifications page (exact time + duty time); member home pinned card shows the private message at the top.
- Admin: notification "<Name> accepted <role> for <event>"; admin home waiting / declined rows get "Email" (mailto) + "Send message"; Filament Announcements form gets an optional "Only for this member" select (own-branch members only).
- "Send message" opens the Filament announcement create form prefilled with the member and the duty.

## Data changes
- `announcements.recipient_id` nullable FK to users (null = branch/all-branches, as now). Additive; existing rows unchanged.
- Pins: one private pin per recipient, separate from the branch/all pins (a private pin never replaces the branch pin).

## Permissions
- Only admins of the member's branch (and the super-admin) can send a private message to that member. Enforced in `AnnouncementPolicy` and the branch scope, plus tests.
- A private message is visible only to its recipient (and admins of that branch); never on the public site, never in other members' lists.
- `recipient_id` is not mass-assignable from member input; only set through the admin form.

## Proposed interface (approve before build)
- `DutyRosterService::respond()`: also sends a new `DutyAccepted` notification to the branch admins on accept (same settings rule as `DutyDeclined`: always in-app, email if the admin wants duty emails). No new public method.
- `AnnouncementPins::pin()` / `pinnedFor(?User $viewer)`: the scope includes `recipient_id`; `pinnedFor` returns the viewer's private pin first. No new public method.
- `AdminTodo`: waiting/declined rows carry `contact` (email) and `messageUrl`. No new public method.
- Error cases: pinning a private message for a member outside the admin's branch → 403 (policy); recipient not in the selected branch → validation error.

## Out of scope
- Phone numbers on accounts (no column today; Backlog).
- Automatic "no answer after X hours" alerts (owner chose no timer).
- SMS / Messenger channels.
- Replies or chat between member and admin.

Tasks: [[duty-response-alerts-tasks]]
Notes / decisions: [[duty-response-alerts-decisions]] (8 items NEEDS OWNER CONFIRMATION), [[tagalog-strings]], [[pin-publishes-announcement]]

## Built (2026-12-04)
- S1 exact sent time and bold duty time on notifications (`App\Support\NoticeTime`, `x-notification-item`).
- S2 `DutyAccepted` to own-branch admins and super-admins from `DutyRosterService::respond()`.
- S3 migration `2026_12_04_100000_add_recipient_id_to_announcements_table` (nullable FK, cascade on delete); scopes `forMember`, `notPrivateToOthers`, `publicSite`; policy `messageMember`.
- S4 private pin per recipient, separate from branch pins; "FOR YOU · FROM YOUR ADMIN" label; "Got it" unpins and marks read.
- S5 Filament "Only for this member" select (own-branch members); locked once notified; prefill from `?recipient=&assignment=`.
- S6 admin home "Duty replies" card (`AdminTodo::replies()`): "No answer yet" and "Can't", next 14 days, Email (mailto) and Send message.
- Also: the admin More sheet uses Filament navigation; `HardeningTest` updated; `AdminMoreSheetTest` added.
- Not done: browser check (phone, tablet, PC, light and dark) by owner.
