# Equipment QR loans tasks
Spec: [[equipment-qr-loans]]
Start only after: homepage audit branch done, owner approves the module interface in the spec, owner answers the 3 "still to confirm" items (or accepts defaults).
Branch: `feature/equipment-qr-loans`

- [x] 1. Data: migrations `equipment_items` + `equipment_loans`, models (`BelongsToBranch`, `$fillable`, token generated on create), factories, policies, seeder (about 10 items per branch, a few open loans). Tests: scoping, policy cross-branch, token not fillable. Done 2026-11-30 (`dbbe496`, review fixes `5a5ea65`). Carry-overs from review: slice 2 double-borrow test (row lock is the only guard); slice 4 hide loan create/edit/delete in Filament (super-admin passes the policy via Gate::before) and keep item `status` read-only while a loan is open.
- [x] 2. Service (tests first): `EquipmentLoanService`, `ScanState` + `ReturnCondition` enums, exceptions. Tests: borrow, return, double borrow, not your loan, admin return, damaged → maintenance, other branch. Done 2026-11-30 (`e0ac59e`, review fixes after). Note: on the scan page an admin scanning someone else's borrowed item sees BorrowedByOther; admins force-return via Filament "Mark returned" (slice 4).
- [x] 3. Scan page: routes, `EquipmentScanController` (thin), Form Request for return, `equipment/scan.blade.php`, login-and-back redirect, throttle. Tests: guest redirect, 404 token, borrow/return over HTTP. Done 2026-11-30 (`beb187a`, review fixes after). Not yet checked in a real browser at 360px / dark mode.
- [x] 4. Filament: `EquipmentItemResource` (CRUD, filters, Borrowed-by column, loans relation manager, Mark returned action). Tests: branch-admin sees own branch only. Done 2026-11-30 (`da89044`, review fixes after). Items with loan history cannot change branch. No delete action on items (retire instead); owner to confirm.
- [ ] 5. QR labels + dashboard: install `chillerlan/php-qrcode`, `QrLabel` helper, print labels page + bulk action, "Borrowed by you" dashboard card. Tests. Then reviewer + brain update.

## v2 (park in [[Backlog]] until v1 is done)
- Overdue reminders (scheduler + Phase 5 notifications).
- Optional in-app scanner (`qr-scanner` npm) for admins doing a stock check.
- Stock-check mode: scan every item, update `last_checked_at`.
