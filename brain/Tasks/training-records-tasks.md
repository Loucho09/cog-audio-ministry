# Training records tasks
Spec: [[training-records]]
Branch: `feature/training-records` (from `main`)

Each slice: build → `php artisan test` → `./vendor/bin/pint --dirty` → `npm run build` (if UI) → commit → reviewer → fix → commit → tick.

- [x] **Slice 1: data + service (backend-builder).** Done 2026-12-01: 8ff24fb + review fixes e852637 (member role required, record-branch check on update). 30 training tests, full suite 1304 pass / 1 skip. Migrations `skills`, `training_records`; models `Skill`, `TrainingRecord` (`$fillable`, `BelongsToBranch`), `TrainingLevel` enum, factories, `SkillSeeder` (starter skills) + demo records in `DatabaseSeeder`. `TrainingRecordService` + `TrainingRecordException`. Pest tests on the service interface first (rules above, cross-branch rejection).
- [x] **Slice 2: policies + Filament (backend-builder).** Done 2026-12-01: e25911a (`SkillPolicy`, `TrainingRecordPolicy`, Filament `SkillResource` and `TrainingRecordResource` in the "Training" nav group, saves via the service) + review fixes 1c357a9 (searchable "Name (Branch)" selects capped at 50, ex-member record editable when member unchanged, trainer account vs typed name exclusive). Reviewer: no must-fix issues.
- [x] **Slice 3: member dashboard card (frontend-builder).** Done 2026-12-01: 53ca682 ("My training" card, `partials/dashboard-training.blade.php`, `ScrollRevealTest` count 7→8) + ac8fadd (service enforces one trainer: account wins, typed name dropped). Reviewer: no must-fix issues.
- [x] **Brain (brain-keeper):** spec status, Roadmap Phase 6 line, Backlog items. Done 2026-12-01: previous brain commit a1c4ff5 (slice 1); this slices 2-3 update is uncommitted on this branch. Session handoff: see session handoff.

## Test status
- Training suite: 53/53 pass.
- Full suite: see session handoff.

## Blocked
(none)
