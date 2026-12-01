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
