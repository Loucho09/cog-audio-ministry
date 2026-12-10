# Security audit run-7 (2026-12-10)
Date: 2026-12-10
Status: done. 0 confirmed, 1 needs_validation (fixed in e508fa9), 0 rejected.
Related: [[security-audit-skill-and-ai-safety-rules]], [[security-audit-fixes-2026-12-06]], [[roster-export]], [[csv-writers-rfc-4180-escape]], [[Backlog]], [[Roadmap]]

## Scope
- Quick, scoped run of the security-audit skill over the release delta `6a6e94a..efb809f` (64 files): simple roster, removal of the Filament `/admin/login` page, account activation on password set, roster export with dompdf, multi-assign, preacher and slot_label fields.
- Plus re-checks of the run-5 open leads.
- Source-only. This Windows host has no OS sandbox, so nothing was executed.
- Reports kept outside the repo at `~/security-audit-skill/COG_AUDIO/run-7` (REPORT.md, NEEDS-VALIDATION.md, findings.json).

## Result
- 0 confirmed, 1 needs_validation, 0 rejected.
- 13 of 14 in-scope units covered. The coverage critic found no gaps.
- The needs_validation lead `csv-export/fputcsv-backslash-escape-splits-guarded-cell` was fixed in e508fa9 on `feature/roster-export` (pushed). Two regression tests failed before the fix and pass after. See [[csv-writers-rfc-4180-escape]].
- Run-5 leads `password-reset-email-limiter-key-collation-bypass` and `reset-password-invalid-user-message-account-enumeration`: resolved, fixed in eca6943.
- Run-5 deferred unit (recovery gate for admins who existed before deploy): checked, the gate fails closed.

## Parked
- Hardening and one flaky test: see [[Backlog]] "Parked from security audit run-7".
