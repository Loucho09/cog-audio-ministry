# Training records
Status: done, merged to local main (not pushed) (2026-12-01, `feature/training-records`; owner browser check OK)
Phase: 6 (Training)
Goal: know who is trained on what. Admins log a training (member, skill, level, date, trainer). Members see their own skills on the dashboard. Later, reports and the duty roster can use it ("who can run FOH solo?").
Users: member (sees own records), branch-admin (manages own branch's records), super-admin (all branches, manages the skills list).

## Decisions (Claude picked defaults 2026-12-01; owner asked "decide what is best")
1. **Skills are a managed list** (`skills` table, Filament), not hardcoded. Ministries add/rename skills over time; no code change needed. Global (shared by all branches) so reports compare across branches. Only super-admin edits the list. Seeder adds a few generic starter skills marked as editable placeholders (Mixing console, Microphones and stage setup, Livestream audio, Recording); owner renames as needed.
2. **Trainer = member account OR free text.** `trainer_id` (nullable user) plus `trainer_name` (nullable text) for outside trainers. At least one is required.
3. **Three levels:** `learning` (in training), `assisted` (can do it with help), `solo` (can run it alone). Small enough to fill quickly; `solo` is what the roster/reports need later.
4. **History, not overwrite.** Each training is a new row (moving from assisted to solo = new record). A member's current level per skill = their latest record. Admins can edit or delete a row to fix mistakes.

## Screens / routes
- Filament `Skills` resource (super-admin only): name, description, sort order, active toggle.
- Filament `Training records` resource (branch-admin own branch, super-admin all): list with filters (skill, level, member, date range), create/edit/delete.
- Member dashboard: "My training" card: each skill with current level and last trained date. Read-only. Empty state when none.
- No public pages.

## Data changes (new tables only, no change to existing data)
`skills`
- `id`, `name` string 80 unique, `description` string 255 nullable, `sort_order` unsigned small int default 0, `is_active` bool default true, timestamps.

`training_records`
- `id`, `branch_id` (FK restrict, indexed, `BelongsToBranch`, copied from member), `user_id` (member, FK cascade), `skill_id` (FK restrict), `level` string 20 (`learning | assisted | solo`), `trained_on` date, `trainer_id` nullable FK users nullOnDelete, `trainer_name` string 120 nullable, `notes` string 500 nullable, `recorded_by_id` nullable FK users nullOnDelete, timestamps.
- Indexes: (`user_id`, `skill_id`, `trained_on`), (`branch_id`, `skill_id`).

## Module interface (proposed, needs owner approval)
`App\Services\TrainingRecordService` (constructor-injected, no external adapters so no interface/seam needed):
- `record(User $actor, User $member, Skill $skill, TrainingLevel $level, CarbonImmutable $trainedOn, ?User $trainer = null, ?string $trainerName = null, ?string $notes = null): TrainingRecord`
- `update(User $actor, TrainingRecord $record, array $changes): TrainingRecord` (same rules as record)
- `currentSkills(User $member): Collection` — one row per skill: skill, current level, last `trained_on`, trainer label. Used by the dashboard card (and reports later).

`TrainingLevel` = backed enum (`learning`, `assisted`, `solo`) with labels.

Errors: `TrainingRecordException` (domain exception, message shown in Filament) when:
- member is not in the actor's branch (super-admin exempt),
- member has no branch / is not an active member,
- skill is inactive,
- `trained_on` is in the future,
- neither trainer nor trainer name given, or trainer is from another branch (super-admin trainer allowed).
Authorization (can the actor manage records at all) stays in `TrainingRecordPolicy` + `SkillPolicy`; branch visibility via the existing `BelongsToBranch` scope, nowhere else.

## Permissions
- Member: sees only own records (dashboard). Cannot create/edit.
- Branch-admin: CRUD records for own-branch members; read-only skill list; cannot see other branches.
- Super-admin: everything, plus skills CRUD.
- `/admin` stays admin-only.

## Notes from slice 1 build
- Only accounts with the `member` role can be trained (same eligibility as the duty roster).
- Deleting a member account deletes their training history (`user_id` cascade). Trainer / recorder are set to null instead.
- Editing an old record whose skill was later deactivated is allowed (typo fixes); switching a record TO an inactive skill is not.
- `currentSkills()`: latest record wins, even if it is a lower level.

## Build notes (2026-12-01)
- Filament resources sit in a "Training" nav group.
- Trainer exclusivity: a member account wins; if both are given, the typed trainer name is dropped (enforced in the service).
- Super-admin dropdowns show "Name (Branch)", searchable, capped at 50 options.
- Ex-member records stay editable when the member is unchanged.
- Skills are retired via `is_active`. A skill that is in use cannot be deleted (FK restrict).

## Out of scope (v1)
- Certificates, file uploads, expiry/renewal reminders.
- Members requesting training or self-reporting.
- Using levels in the duty roster (e.g. only `solo` can be FOH): park for later.
- Reports (separate Phase 6 feature, next).

Tasks: [[training-records-tasks]]
