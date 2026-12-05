# Simple UX Phase 5: Equipment
Status: done, merged to local main (not pushed) (2026-12-01, `feature/simple-ux-equipment`); owner check pending
Phase: Simple UX phase 5 (see [[simple-ux]]); touches Phase 6 equipment ([[equipment-qr-loans]], [[equipment-in-app-scanner]])
Goal: borrowing and returning gear is obvious: 3 big condition buttons, a plain reason when gear can't be borrowed, and help on the scanner page.
Users: member, branch-admin, super-admin
Rules: [[simple-ux-principles]] · Words: [[Glossary]] · [[tailwind-literal-class-names]]
Approval: auto-approved under autonomous run mode 2026-12-01 (recommended options chosen).

## Screens / routes (no new routes)
- `equipment.scan` (`/e/{token}`): return form = 3 submit buttons (Good / Missing a part / Damaged) with an optional note box above them ("Add a short note if something is wrong"). One tap on a button returns the gear. Status shown with `x-status-pill`.
- Unavailable gear: reason card (pill + plain sentence + one next step) instead of "Not available / in maintenance status".
- `equipment.scanner` (`/scan`): short "How to scan" help, camera-blocked help, friendly "not found" message. JS camera messages already exist; wording softened.
- Filament `EquipmentItemResource` "Mark returned": same labels via the shared enum label.

## Interface additions (module: equipment loans)
- `App\Enums\UnavailableReason` (string enum): `borrowed_by_other`, `being_fixed`, `not_in_use`, `other_branch`. `tone()` returns the status-pill tone.
- `EquipmentLoanService::unavailableReason(User $user, EquipmentItem $item): ?UnavailableReason`. Returns null when the user can borrow it or already holds it. Branch check first (a cross-branch user never learns who borrowed it). No exceptions.
- `EquipmentLookup::byShortCode()` unchanged. Not-found text moves to `lang/en/terms.php`.
- `ReturnCondition::label()` and `EquipmentStatus::label()` read `lang/en/terms.php` so Blade and Filament share one source.

## Data changes
None. `return_note` already exists. Enum values unchanged. Labels only.

## Colours
Brand-only: needs-you (accent red) for fixed / not in use / other branch; waiting (grey) for borrowed by someone; done (blue) for ready to borrow. No green, no amber.

## Permissions
Unchanged. Policies and branch scoping untouched. Other-branch users get no borrower name.

## Out of scope
Phone scanner owner check (still pending), a "report a problem" flow, due-date reminders, any new package.
Tasks: [[simple-ux-equipment-tasks]]
