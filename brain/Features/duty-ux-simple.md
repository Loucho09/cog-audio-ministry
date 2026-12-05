# Duty flows, simple (Simple UX phase 4)
Status: built 2026-12-01 on `feature/duty-ux-simple`, merged to main; owner check pending. Plan and interface auto-approved under autonomous run mode 2026-12-01.
Phase: cross-cutting follow-up, Simple UX phase 4 of [[simple-ux]]
Goal: replace "events, then assignments, then a modal" with a week board for admins, a two-button duty card for members, and a plain cover request with a 3-step tracker. Words: [[Glossary]]. Rules: [[simple-ux-principles]]. Mockup: owner image 4 (2026-12-01).
Users: member, branch-admin, super-admin (picks a branch)

## Screens / routes (Blade, no Filament)
1. **Admin week board** `GET /roster?week=YYYY-MM-DD&branch=ID&pick=EVENT-ROLE` (`roster.board`). "Week of Dec 7" (Monday start), pill "N spots still empty", buttons "Copy last week" and "Send to members (N)". One card per service (stacks on phones), one chip per seat. Seat tones (brand-only, no green/amber, each = colour + icon + word):
   - said yes = Done (primary blue, check, "Said yes")
   - waiting (not replied, or looking for cover) = Waiting (grey outline, clock)
   - can't make it = Needs you (accent red, alert, "Can't make it")
   - empty = dashed outline, plus icon, "Empty"
   Tapping an empty or can't-make-it seat opens the picker row (server side, `pick` param): "Tap an empty spot: Wed 7PM · Camera" with member chips "Carlo · free", "Paul · away" (struck through, disabled) and "+ Guest name". Legend line under the board.
   Posts: `roster.assign` (member), `roster.guest`, `roster.copy`, `roster.send`.
2. **Member duty card** (on the member dashboard, above the old reply list): "Your next duty · in 4 days", date and time, "Empowered Night · Camera · arrive 5:00 PM" (arrive time = service start minus `ministry.duty_arrive_minutes_before`, default 30). Buttons "Yes, I'll serve" (`duties.accept`) and "I can't". "I can't" opens "Sorry you can't make it. Why? (optional)" with chips Work / Sick / Travel / Family / Other, then "Ask someone to cover" or "Just decline" (`duties.decline` with `reason`). Admins are told right away (new `DutyDeclined` notification, reason inside the message).
3. **Cover request**: "Who can cover Sat 5:30 PM, Camera?" with "Ask everyone in my branch" or "Ask one person" (select of free teammates), "Send request" (`swaps.ask`). Member side "Your cover request" step tracker Asked, Carlo said yes (or "Someone said yes"), Admin OK, and "You're still on duty until the admin approves. We'll tell you." Admin side row on the board: "Ben → Carlo · Sat 5:30 PM Camera" with "Approve" / "Not this time" (`swaps.approve`, `swaps.reject`).

## Interface additions (deep modules; controllers only call these)
Existing rules are reused, not copied. Errors are `RosterRuleViolation` (message is shown to the person); authorization is the Policy in the controller plus a fail-closed check in the service.

`DutyRosterService` (the one place for seat and blocker rules)
- `seatsBetween(User $admin, CarbonInterface $from, CarbonInterface $to): Collection<Seat>`: every seat of every event starting in the range, scoped with `Event::visibleTo($admin)`. `Seat` (App\Support\Seat): event, role, index, assignment|null, state `yes|waiting|declined|empty`, `needsSomeone()`. Rule: admins never serve (legacy admin-held rows ignored); declined seats = min(short, declined rows) per event+role; guests count. Replaces the copies in `AdminTodo` and `AdminDashboardData`. Never throws.
- `blockedIds(Collection $userIds, Event $event): Collection`: batch form of the serving and away checks for lists (two queries).
- `blockersFor(Collection $userIds, Event $event, ?DutyRole $role = null): Collection` and `blockedEventIds(User $member, Collection $events): Collection`: batch forms (reviewer fix, no N+1).
- Data: additive `duty_assignments.notified_at` so "Send to members" is idempotent.
- `blockerFor(User $member, Event $event, ?DutyRole $role = null): ?string`: `declined|serving|away|null`. Advisory (no locks): the authoritative checks stay inside `assign()`.
- `respond(..., ?string $reason = null)`: new optional reason from `DECLINE_REASONS` (work, sick, travel, family, other). Unknown reason throws. A decline tells the branch admins (after commit, failures reported not thrown).

`DutySwapService`
- `coverableBy(User $member): Collection<DutySwap>`: open covers the member could take (branch scope + `blockerFor`). Replaces the copies in `MemberTodo` and `DashboardController`. `claim()` keeps its own messages.
- `coverCandidates(DutyAssignment $duty, User $member): Collection<User>`: free teammates for "Ask one person".
- `askForCover(DutyAssignment $duty, User $member, ?User $target = null, ?string $reason = null): DutySwap`: accepts an unanswered duty first ("You're still on duty"), then offers. Errors: not yours, already started, already has a request, target is self/admin/other branch/busy/away. A targeted swap can be claimed only by the target. `DutySwapUpdated::REQUESTED` tells the target.
- `approve()` / `reject()` unchanged; new Policy ability `decide`.

`WeekBoard` (new, App\Services)
- `week(User $admin, CarbonImmutable $monday, ?int $branchId = null): WeekView` (branch, monday, services cards with seats, `needsSomeone` count, `unsent` count, `covers` waiting for OK). Branch-admin always gets own branch; super-admin picks one (default main).
- `candidates(User $admin, Event $event, DutyRole $role): Collection` of {user, state free|away|busy|declined}.
- `copyLastWeek(User $admin, Branch $branch, CarbonImmutable $monday): int`: for each service's duties last week, fills the same seat this week if empty. Never overwrites, skips blocked people, silent. Returns how many it filled.
- `sendToMembers(User $admin, Branch $branch, CarbonImmutable $monday): int`: notifies members with a not-yet-told "Please reply" duty this week (`DutyAssigned`, same module). Returns how many.
- Board assignments are silent until "Send to members" (decision: that is what the button is for; the Filament roster still notifies at once).
- Errors: non-admin throws `RosterRuleViolation`.

## Data changes
- Additive migration: `duty_swaps.requested_user_id` nullable FK (users, nullOnDelete). Needed for "Ask one person". No existing data changes.
- No column for the decline reason: it lives in the admin notification (not needed on the board).
- Config: `ministry.duty_arrive_minutes_before` (30).

## Permissions
Board and its actions: `viewAny`/`update` on Event (branch-admin of that branch; super-admin via Gate::before). Duty card: own duty only (`respond`, `offerSwap`). Approve/reject: new `DutySwapPolicy::decide` (service `canDecide` still enforces self-approval rule). Every query uses `visibleTo`.

## Out of scope (parked in [[Backlog]])
Removing an assignment from the board, drag and drop, calendar view, auto-fill, reason column, target says "I can't cover", dropping the older "Needs attention" tiles.

## Changed 2026-12-03
- Admin To do rows (per item) on the admin home: [[admin-todo-per-row]].
- Week board phone view: one service at a time, picker sheet: [[week-board-phone]]. Desktop board unchanged.
- A branch-admin asking for another branch on the board gets 403 (copy, send and assign too): [[admin-branch-switch-403]].
- Full summary: [[admin-dashboard-mix]].

Tasks: [[duty-ux-simple-tasks]]
Notes / decisions: [[simple-ux-principles]], [[tailwind-literal-class-names]]
