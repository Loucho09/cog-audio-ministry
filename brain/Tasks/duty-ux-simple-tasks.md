# Duty flows simple: tasks
Spec: [[duty-ux-simple]]. Built 2026-12-01 under autonomous run mode (auto-approved).

- [x] A. Shared rules in one place: `Seat`, `seatsBetween`, `blockerFor`, `blockedIds`, `coverableBy`; AdminTodo, AdminDashboardData, MemberTodo, DashboardController use them (tests: `DutySeatsTest`)
- [x] B. Week board read view (`WeekBoard::week`, route `roster.board`, controller, view, nav link, admin dashboard button) (tests: `WeekBoardTest`)
- [x] C. Assign from an empty spot, guest, Copy last week, Send to members (same commit as B; tests: `WeekBoardTest`)
- [x] D. Member two-button duty card, decline reasons, `DutyDeclined` notification (tests: `DutyCardTest`)
- [x] E. Cover request: `duty_swaps.requested_user_id`, `askForCover`, `coverCandidates`, target notice, tracker (tests: `CoverRequestTest`)
- [x] F. Admin Approve / Not this time row on the board (tests: `CoverApprovalTest`)
- [x] G. Brain, Roadmap, Backlog, simple-ux phase row

## Commit grouping
Slices A to F landed in one code commit (they share files: routes, AdminTodo, DutySwapService, lang, board view), then one brain commit. Each slice was built and its tests were green before the next began.

## Blocked
(none)

## Reviewer fixes (2026-12-01)
- [x] `duty_assignments.notified_at` (additive, nullable): "Send to members" claims each duty atomically (`update ... whereNull('notified_at')`) inside a per-branch-and-week `Cache::lock`; `assign()` with notify also sets it, so the board never re-sends.
- [x] `candidates()` and `coverableBy()` batched (`blockersFor`, `blockedEventIds`).
- [x] Tests: send once under double call, decline recipients, failed ask leaves duty Assigned, started duty has no card.
- [x] `week` must be `Y-m-d`; branch read with `integer()`; picker disabled chips have aria-label; "everyone" radio is checked.
- [x] Targeted request: "No answer? Ask everyone instead" (`DutySwapService::askEveryoneInstead`, route `swaps.ask-everyone`). Backlog item c now covers only a "Not me" button for the person asked.
