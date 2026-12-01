# Training records tasks
Spec: [[training-records]]
Branch: `feature/training-records` (from `main`)

Each slice: build → `php artisan test` → `./vendor/bin/pint --dirty` → `npm run build` (if UI) → commit → reviewer → fix → commit → tick.

- [x] **Slice 1: data + service (backend-builder).** Done 2026-12-01: 8ff24fb + review fixes e852637 (member role required, record-branch check on update). 30 training tests, full suite 1304 pass / 1 skip. Migrations `skills`, `training_records`; models `Skill`, `TrainingRecord` (`$fillable`, `BelongsToBranch`), `TrainingLevel` enum, factories, `SkillSeeder` (starter skills) + demo records in `DatabaseSeeder`. `TrainingRecordService` + `TrainingRecordException`. Pest tests on the service interface first (rules above, cross-branch rejection).
- [ ] **Slice 2: policies + Filament (backend-builder).** `SkillPolicy`, `TrainingRecordPolicy`; Filament `SkillResource` (super-admin), `TrainingRecordResource` (create/edit call the service; filters skill/level/member/date). Tests: branch-admin cannot see/edit other branch, member blocked from `/admin`, branch-admin cannot edit skills. From slice 1 review: form must NOT expose `branch_id`/`recorded_by_id`; saves go through the service (test that a Filament save cannot change `branch_id`); skills are retired via `is_active`, not deleted when in use (FK restrict).
- [ ] **Slice 3: member dashboard card (frontend-builder).** "My training" card using `currentSkills()`; empty state; light/dark; 360px check. Feature test: member sees own, not others'.
- [ ] **Brain (brain-keeper):** spec status, Roadmap Phase 6 line, session handoff.

## Blocked
(none)
