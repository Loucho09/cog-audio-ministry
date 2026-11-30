# Equipment QR borrow and return
Status: planned (spec written 2026-11-30, build after homepage audit branch is done)
Phase: 6 (first feature of Equipment)
Goal: every piece of audio gear (mic, cable, IEM pack, stand, DI box) has a QR label. A member scans it with their phone camera to borrow it, and scans again to return it. Admins always know what is out, who has it, and since when. Replaces paper logbooks and barcode scanners: any phone camera works, no extra hardware.
Users: member (borrows/returns own items), branch-admin (manages own branch's items, prints labels, sees and closes loans), super-admin (all branches).

## Owner decisions (2026-11-30)
- Items are audio equipment (not books).
- The member scans with their own phone.
- New packages are OK (see [[package-php-qrcode]]).
- Spec now, build after the homepage audit branch ([[join-modal-fix-and-audit]]) is finished.

## Still to confirm with owner (defaults used until answered)
1. Due date: default = no due date, admin may set one per loan. Overdue reminders are v2.
2. Cross-branch: default = a member can borrow only items of their own branch.
3. Admins borrowing: default = yes, same rules as members.

## How scanning works (no in-app scanner in v1)
- The QR encodes a URL: `https://<site>/e/{qr_token}`. `qr_token` is random (32 chars), never the item ID, so labels cannot be guessed or enumerated.
- The phone's normal camera opens the link. Not logged in → login → back to the item page (Laravel `intended` redirect).
- The item page shows one big action based on state: Borrow / Return / "Borrowed by <first name> since <time>" / Not available (maintenance or retired).
- Works on any phone camera, so no camera permission, no HTTPS-only camera API, no JS scanner package in v1.

## Data (new tables)
`equipment_items`
- `id`, `branch_id` (FK, BelongsToBranch), `name` (string 120), `category` (string 60, e.g. Microphone, Cable, IEM, Stand, DI), `serial_no` nullable, `location` nullable (e.g. "Booth cabinet A")
- `qr_token` (string 32, unique, generated on create, not fillable)
- `status`: `available | borrowed | maintenance | retired` (default available)
- `notes` text nullable, `last_checked_at` datetime nullable, timestamps

`equipment_loans`
- `id`, `equipment_item_id` (FK), `branch_id` (FK, copied from item for scoping), `user_id` (borrower FK)
- `borrowed_at`, `due_at` nullable, `returned_at` nullable
- `returned_by_id` nullable (user who closed it: the borrower, or an admin force-return)
- `return_condition`: `ok | damaged | missing_parts` nullable, `return_note` string 500 nullable
- timestamps. Open loan = `returned_at` is null. At most one open loan per item (enforced in the service with a row lock).

## Module interface (proposed, waiting for owner approval before coding)
`App\Services\EquipmentLoanService` (injected; controllers and Filament only call this):
- `stateFor(User $user, EquipmentItem $item): ScanState`
  enum `ScanState`: `CanBorrow`, `CanReturn`, `BorrowedByOther`, `Unavailable`, `OtherBranch`
- `borrow(User $user, EquipmentItem $item, ?CarbonInterface $dueAt = null): EquipmentLoan`
  throws `EquipmentNotAvailable` (borrowed, maintenance, retired), `EquipmentOtherBranch`
- `return(User $actor, EquipmentItem $item, ReturnCondition $condition, ?string $note = null): EquipmentLoan`
  throws `NoOpenLoan`, `NotYourLoan` (members may only return their own; admins of the item's branch may return any)
- `openLoansOf(User $user): Collection<EquipmentLoan>` (for the dashboard card)
Rules inside: DB transaction + `lockForUpdate` on the item so two quick scans cannot double-borrow; item `status` kept in sync (`borrowed` ↔ `available`); `damaged` return sets item to `maintenance`.
Seam: none needed beyond the service (no external service). QR rendering is a small `QrLabel` helper around the package, used only by the label view.

## Screens / routes
- `GET /e/{qrToken}` (auth) → item page (`equipment.scan`)
- `POST /e/{qrToken}/borrow` (auth, throttled) → `equipment.borrow`
- `POST /e/{qrToken}/return` (auth, throttled) → `equipment.return` (condition + optional note)
- Member dashboard: "Borrowed by you" card (item, since, due) with Return link.
- Filament `/admin/equipment`: item CRUD, status/category filters, "Borrowed by" column, relation manager with loan history, admin "Mark returned" action.
- Filament bulk action "Print QR labels" → print page (`/admin/equipment/labels?ids=…`): grid of labels with QR, item name, branch, short code. A4, cut lines, works on plain paper or sticker sheets.
- Mobile first (scan page is used standing in the booth), both themes, app brand (console labels, `rounded-console`, no gradients).

## Permissions
- `EquipmentItemPolicy` / `EquipmentLoanPolicy`: branch-admin only own branch; super-admin via `Gate::before`; members cannot reach `/admin`.
- Scan page: any logged-in member; actions decided by `stateFor` (other-branch items show read-only info).
- Scoping via `BelongsToBranch` (one central place), no ad hoc `where('branch_id')`.
- Tests: happy path borrow/return, double-borrow race, member returning someone else's item (403), branch-admin cross-branch (403), unknown token (404), guest redirected to login and back.

## Out of scope (v1)
- In-app camera scanner (v2, optional; phone camera already works).
- Overdue reminders and notifications (v2, reuse Phase 5 notifications).
- Reservations / booking gear ahead of an event.
- Linking loans to duty assignments or events.
- Reports and CSV export (Phase 6 Reports feature).
- Training records.
- Books / library items.

Tasks: [[equipment-qr-loans-tasks]]
Notes / decisions: [[package-php-qrcode]]
