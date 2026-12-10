# Security audit run-8 (2026-12-11)
Date: 2026-12-11
Status: done. 0 confirmed, 1 needs_validation (fixed on `fix/csv-semicolon-guard`), 0 rejected.
Related: [[security-audit-run-7-2026-12-10]], [[accounts-platinum]], [[csv-writers-rfc-4180-escape]], [[Backlog]]

## Scope
- Quick, scoped run over everything changed since run-7 (`efb809f..d6357f3`): the accounts redesign, the CSV quoting fix, the Laravel, Carbon and Guzzle update.
- Code reading only. Older code was covered by earlier runs.
- Reports are outside the repo at `~/security-audit-skill/COG_AUDIO/run-8`.

## Result
- The redesign kept the action rules, branch limits, form tokens, password checks and escaping. The coverage critic found no gaps.
- The run-7 CSV lead is resolved (e508fa9).
- New lead `csv-export/alternate-separator-splits-unquoted-cell`: a name like `A;=1+1` could become a formula cell in a spreadsheet app that also splits on `;`. Not confirmed, because it depends on the admin's app.
- Fix: `CsvCell::safe` now also puts a quote mark before a formula that follows `;`, a tab or a line break. It covers the duty report and the roster export. Ordinary names stay the same. Tests: `tests/Feature/Security/CsvSemicolonFormulaTest.php`.
