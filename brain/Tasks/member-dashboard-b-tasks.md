# Member dashboard B: tasks
Spec: [[member-dashboard-b]]. Branch `feature/member-dashboard-b`. After each slice: `php artisan test`, `./vendor/bin/pint`, `npm run build`, then commit.

## Interface (approved by owner 2026-12-03)
`App\Services\AnnouncementPins` (deep module; injected via the container)
- `pin(User $actor, Announcement $announcement): Announcement`: authorizes with the `pin` policy ability, then in one transaction unpins any other pin in the same scope (same `branch_id`, or both null) and sets `is_pinned = true`, `pinned_at = now()`. Throws `AuthorizationException` (403).
- `unpin(User $actor, Announcement $announcement): Announcement`: same authorization; `is_pinned = false`, `pinned_at = null`. Throws `AuthorizationException`.
- `pinnedFor(?User $viewer): Collection<Announcement>`: live pins only. Guest → empty. Member/branch-admin → all-branches pin first, then own-branch pin (max 2). Super-admin → all-branches pin first, then every branch's pin (for the admin overview).
- `AnnouncementPolicy::pin(User, Announcement)`: same rule as `update` (own branch, branch-admin); super-admin passes via `Gate::before`. Branch-admins can never touch all-branches rows (already true).
- Filament create/edit pages call `pin()` / `unpin()` after save when the toggle changes, so the "one per scope" rule lives in one place.

## Migration plan (approved 2026-12-03)
1. Add `pinned_at` nullable timestamp after `is_pinned` + index `[branch_id, is_pinned]`.
2. Backfill: for rows with `is_pinned = true`, set `pinned_at = updated_at`.
3. Clean up: per scope, keep only the newest pinned row pinned; set `is_pinned = false` on older ones. (Changes existing data; only demo data today.)
4. `down()`: drop the index and column (the unpinned rows stay unpinned).

## Slices
- [x] S1: migration + `AnnouncementPins` + policy `pin` + factory `pinned()` state + Pest role tests (member, branch-admin, super-admin, guest, replace-in-scope). Commit aabd9ed.
- [x] S2: Filament toggle wired to the module, "Pinned" badge, admin overview "Pinned" card + tests. Commit 2594589.
- [x] S3: phone layout (all sections, bottom menu, empty states). Commit d2ed642.
- [x] S4: tablet rail + PC sidebar layouts. Commit 019d0fc.
- [x] S5: polish: dark mode, 360px, a11y, loading states. Commit ed1f12a.
- [x] Reviewer fixes (pins and member home): commit ba6db3a.
- [x] End: `reviewer` run and fixes applied (ba6db3a), `brain-keeper` brain update (2026-12-03). Final: 1669 tests, 1668 passed, 1 skipped; pint clean; `npm run build` OK. Owner browser check and merge pending.
