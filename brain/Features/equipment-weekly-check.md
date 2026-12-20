# Weekly equipment check
Status: built (2026-12-20, branch `claude/equipment-weekly-check`, uncommitted; owner review pending)
Phase: 7 (post-launch)
Goal: every piece of gear gets looked at once a week, and admins are reminded on Saturday morning.
Users: branch-admin (own branch), super-admin (any branch). Members see nothing new.

## Rules (agreed with the owner)
- Due 7 days after the last check, or now if never checked. Retired gear is never due. Borrowed gear is not due while out ("Checks after return"). Gear in Maintenance stays due like the rest.
- Only admins mark a check: branch-admin for own-branch items, super-admin any (`EquipmentItemPolicy::check`, same as `update`).
- A check asks for a result, OK or Needs repair, plus an optional note (max 500). It sets `last_checked_at = now` and adds a history row. Needs repair also sets the status to Maintenance, unless the item is Borrowed or Retired.
- Saturday 08:00 Asia/Manila (`equipment:check-reminders`, `withoutOverlapping`): each branch with due gear sends one Alert to its branch-admins (":count gear items are due for a check at :branch"); super-admins get one combined Alert for all branches. Branches with nothing due are skipped. Database channel only, never email. The Alert opens the gear list with the "Due or overdue" filter on.

## Screens / routes
- `/admin/equipment` (Gear list): "Next check" column (date; "Overdue · date" or "Never checked" as a danger pill; "Checks after return"; "Not needed"), "Due or overdue" filter, ⋮ menu → Mark checked, bulk Mark checked.
- Gear item edit page: "Check history" (read-only, newest first, 5 a page).
- `/e/{qr_token}` (QR gear page): "Weekly check" card with last/next check and OK / Needs repair buttons, only for allowed admins. `POST /e/{qr_token}/check` (`equipment.check`, auth, `throttle:20,1`, `MarkEquipmentCheckedRequest`).

## Data
`equipment_checks` (new table, additive): branch_id, equipment_item_id (cascade), checked_by (nullable, null on user delete), result (`ok` | `needs_repair`), note (500, nullable), checked_at, timestamps.

## Code
- Module: `App\Services\EquipmentChecks` (due query, isDue, nextCheckAt, markChecked, dueCountsByBranch). All due rules live here.
- `App\Models\EquipmentCheck`, `App\Enums\EquipmentCheckResult`, `App\Notifications\EquipmentChecksDue`, `App\Console\Commands\SendEquipmentCheckReminders`, `ChecksRelationManager`.
- Copy: `lang/en/gear_checks.php`; Tagalog draft `lang/tl/gear_checks.php` (every line: TODO owner check).
- Tests: `tests/Feature/EquipmentWeeklyCheckTest.php`.

## Decisions
- Super-admins get one combined Alert (not one per branch): fewer Alerts, same link.
- No admin home To do row: the admin home To do is locked to four kinds (`AdminHome::TODO_KINDS`, design lock), so a "Gear checks due" row would not show there without changing the locked design. The Saturday Alert and the list filter cover it.

## Out of scope
Email, checklists per category, photos on a check, editing or deleting a check.
