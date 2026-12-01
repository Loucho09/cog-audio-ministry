# Admins cannot claim a cover request (spec drift fixed)
Date: 2026-12-02 · Status: NEEDS OWNER CONFIRMATION
Related: [[duty-swaps]], [[admins-manage-not-serve]], [[simple-ux-gaps]]

## Decision
- `duty-swaps.md` said "claimer has role member or branch-admin". The code (`DutySwapService::claim()`) blocks every admin ("Admins manage the roster and cannot take swaps.").
- Overnight run rule: keep the code, change the spec. `duty-swaps.md` now says member only.

## Why
- Matches the owner's 2026-11-26 decision [[admins-manage-not-serve]]: admins manage, they do not serve.

## Open point for the owner
- `DutySwapService::approve()` still accepts a claimer with the member **or** branch-admin role. Since claim() already stops admins, this can't happen through the app today. Tighten approve() to member only? Left unchanged (no drive-by change).
