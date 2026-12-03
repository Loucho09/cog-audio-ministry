# One pin per scope
Date: 2026-12-03
Status: accepted
Related: [[member-dashboard-b]], [[announcements]]

## Context
Members need one clear pinned announcement. Pins must work per branch and for all branches.

## Decision
- Reuse the existing `is_pinned` column and add `pinned_at` (nullable timestamp).
- Max one pin per branch, plus one all-branches pin (`branch_id` null).
- Pinning a new announcement replaces the old pin in the same scope.
- Enforced only in `AnnouncementPins`, inside a transaction with a row lock (`lockForUpdate`).
- Migration keeps the newest pin per scope and unpins older ones. Only demo data is affected.
- MySQL `down()` re-adds a `branch_id` index, because MySQL reuses the composite index for the foreign key.

## Why
One place for the rule means controllers, Blade and Filament do not repeat it. The lock stops two admins pinning at the same time from leaving two pins in one scope.

## Consequences
- Filament, tests and any future caller must go through `AnnouncementPins`.
- Old pins are dropped silently by the migration (demo data only).

Date: 2026-12-03
Link: [[member-dashboard-b]]
