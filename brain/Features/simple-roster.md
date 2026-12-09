# Simple roster (week board + add event)
Status: done (uncommitted, awaiting owner check)
Phase: 7 (post-launch UX)
Goal: Make the week board and creating an event easy enough to use without help. Add event kinds so special services and other ministries' fellowships are clear. Owner approved the clickable demo on 2026-12-09: `docs/design/simple-roster/demo.html`.
Users: branch-admin, super-admin (board and add event); member (sees the kind badge on their duties)

Why: Kyle (Dasma) could not tell where the "Spot" list comes from (only Stagetech showed, because it was the only duty role) and asked for "special services" and "Ministry Events" (fellowships of other ministries).

## Screens / routes
- `/roster` (week board, existing `RosterBoardController`):
  - Three step cards at the top: 1 Events (count + "+ Add") → 2 Fill spots ("N of M filled · N need someone" + "Use last week") → 3 Tell the team ("N not told yet" + "Send (N)").
  - Seat looks cut from five to three: blue ✓ said yes, outlined = waiting (or "not sent"), orange dashed "+ Add" = needs someone. A declined seat shows as "+ Add (Name can't)". A cover waiting keeps the covers panel as today.
  - Event card shows a kind badge: "Special service" or "Ministry event · Youth". Regular services have none.
  - Tap a filled seat → small sheet: who, state, "Remove" and "Change person" (slice E).
  - "+ Add event" tile at the end of the grid and in the header.
  - Fix legend colour mismatch (says red, chip is blue dashed).
- Add event sheet on `/roster` (Blade + Alpine, posts to new `roster.events.store`), four questions:
  1. What kind? Regular service / Special service / Ministry event.
  2. Regular → pick a service chip (fills time, length and spots from the service). Special → name. Ministry → name + Hosted by chips.
  3. When: date, start time, "How long?" chips (1, 1.5, 2, 3, 4 hrs). End time is computed.
  4. Who serves: every active duty role of the branch with − / + steppers (0–20). "Missing a role? Add one" creates a duty role for the branch inline.
  - Optional note behind a link. Footer summary "Fri Dec 18 · 6–8 PM · 2 people". Saves, closes, toast with Undo.
- `/admin/events` (Filament): add Kind select and Hosted by field, kind badge column and Kind filter. Spot field gets hint "Spots come from Roster → Duty roles". The Filament form stays for editing and advanced use.
- Member duty cards: kind badge next to the event name.

## Data changes
- `events.kind` string, not null, default `regular` (enum `EventKind`: regular, special, ministry). Existing rows become `regular` (additive, no data loss).
- `events.host_ministry` string(60) nullable; required when kind = ministry, null otherwise.
- `config/ministry.php` → `host_ministries` list (owner to confirm the names).
- No other tables. Inline "add a role" uses existing `duty_roles`.

## Permissions
- Add event and add role: same as today, `EventPolicy::create` and `DutyRolePolicy::create`, branch from the central branch scope (branch-admin only their branch; super-admin picks branch on the board).
- Service picked must belong to the branch; duty roles must be active roles of the branch (same rules as the Filament form).
- Remove / change a seat: `DutyAssignmentPolicy`, only before the event starts.

## Module interface (proposed, waiting for approval)
`App\Services\RosterEvents` (new deep module, injected into the controller):
- `create(User $admin, Branch $branch, NewEvent $data): Event` — `NewEvent` is a small value object (kind, serviceId?, name, hostMinistry?, date, startTime, minutes, slots `[dutyRoleId => qty]`, notes?). Fills name/time/slots from the service for kind regular. Throws `ValidationException` (bad branch service/role, start in the past, duplicate service time, no spots). Creates the event and its `event_duty_slots` in one transaction. Sends nothing.
- `delete(User $admin, Event $event): void` — for the Undo toast; only while the event has no assignments.
`DutyRoles` addition: `addForBranch(User $admin, Branch $branch, string $name): DutyRole` — trims, reuses an existing role with the same name (case-insensitive) or reactivates it, else creates.
`WeekBoard` addition (slice E): `removeSeat(User $admin, DutyAssignment $a): void` — deletes; if the member was already told, sends them a "you're off this duty" notice.

## Out of scope
- Picker without page reload (keep the current `?pick=` sheet; v2 in Backlog).
- Repeating special events, per-ministry contacts, public homepage listing of special events.
- Changing `EventGenerator` (generated events are `regular`).

Tasks: [[simple-roster-tasks]]
Notes / decisions: demo `docs/design/simple-roster/demo.html`; related [[duty-ux-simple]], [[duty-roster]]; decision [[event-kinds]]

## Built (2026-12-09, branch `feature/simple-roster` from `feature/member-phone`, uncommitted)
Slices A-F done, see [[simple-roster-tasks]]. Owner merges and commits.
- Event kinds: `events.kind` (regular, special, ministry) and `events.host_ministry`. Host is cleared unless kind is ministry. Host names come from `config('ministry.host_ministries')` (placeholder list, owner and Kyle to confirm).
- Only regular events link to a weekly service. Special and ministry events refuse a service.
- Regular length defaults to 120 min (Service has no duration, same as `EventGenerator`).
- Regular event posted without spots takes the service's spots.
- `RosterEvents` create and delete, `DutyRoles::addForBranch` (case-insensitive reuse, reactivates a turned-off role). Duplicate service-time check shared as `Event::serviceStartTaken`.
- Add event sheet on `/roster` (routes `roster.events.store`, `roster.events.destroy`, `roster.roles.store`, throttle 30/min). Uses `rounded-card` because the board tests forbid `rounded-console` there.
- Undo only for events added from the sheet in this session (session list `roster.undoable_event_ids`). Otherwise: "To delete it, use Admin → Events."
- Board: three step cards, three seat looks, "+ Add" for empty spots, legend fixed. Kind badge on board and member duty cards.
- Seat sheet: Remove or Change person (route `roster.seats.destroy`, throttle 30/min). `WeekBoard::removeSeat`. Blocked after the event starts. Declined seats are kept as a record and cannot be removed.
- `DutyRemoved` notice (in-app + mail per duty-mail preference) only when the member was already told.
- Shared `x-sheet` ignores taps for 300 ms while sliding in (fixes taps landing on the bottom nav).
- Browser checked on localhost as COG Trece admin (phone and desktop, light and dark). Regular-from-service not clicked (Trece has no services).
- Full suite after the slice F fixes: 2565 (2563 pass, 2 skip, 0 fail); Pint and build pass.
