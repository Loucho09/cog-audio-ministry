# CSV writers use RFC-4180 escape
Date: 2026-12-10
Status: decided, in code on `feature/roster-export` (commit e508fa9, pushed)
Related: [[security-audit-run-7-2026-12-10]], [[roster-export]], [[roster-export-decisions]]

## Context
- A member display name like `A\",=1+1,X` passed `CsvCell::safe`, which checks only the first character.
- `fputcsv` with escape `\` left the quote undoubled. Excel and LibreOffice ended the cell early and read `=1+1` as a new, unguarded cell.
- Affected: roster export CSV (`app/Services/RosterExport.php`) and duty report CSV (`app/Services/DutyReport.php`).

## Decision
- Every `fputcsv` call passes `escape: ''` (RFC-4180 quote doubling).
- Always pass `escape: ''` in any future `fputcsv`.
- The formula guard in `CsvCell::safe` stays as it is.

## Tests
- `tests/Feature/Security/CsvUnicodeFormulaTest.php`: 2 regression tests. Both failed before the fix and pass after it.
