# Virtual basic training: tasks
Spec: [[virtual-basic-training]]. Split: [[training-v1-v2-split]]. Branch: `feature/virtual-basic-training`. Commits: 606d0f58, 22af22d5, 01fdd587, 15fa6258, b7e89bbe, c2555809 (test fixes). Slice 5b is committed after this note. Owner pushes and merges.

The first plan (7 tasks, 2026-12-21) is replaced by the slices below.

## v1 slices
- [x] 1. Orientation backend and gate: `orientation_progress` table, orientation routes, `TrainingLessons` orientation methods, 403 `OrientationRequiredException`. No grandfathering.
- [x] 2. Orientation UI at `/training/orientation`, Stage 2 locked until passed. Review fixes: null-safe redirect, DB transaction + `lockForUpdate` for first-write races, `complete()` gated in the service.
- [x] 3. Mixer simulator at `/training/simulator` (`resources/js/training/mixer/`: dsp, model, ui; pure model with setParam events).
- [x] 4. Guided engine at `/training/guide/{guide}` (`guide/engine.js`, `ui.js`). Parametric EQ guide = lesson 7. Review fixes: auto-advance for already-true steps, per-frame cost, wheel and keys, tanh audio clamp.
- [x] 5a. Three guided lessons: mixer-basics, gain-staging, feedback-killer (new step types `meterPeak`, `ring`, `heard`; simulated ring; RING light).
- [x] 6. Training dashboard at `/training`: `TrainingLessons::dashboard()`, 8 achievements, certificate placeholder note only.
- [x] 6b. Member-home training banner at `/dashboard` (owner ask 2026-12-21: notice it). Commit `01fdd587` on branch, not pushed. Same access check as `/training`; admins excluded.
- [x] 5b. Done 2026-12-21: Mic technique, Signal flow and the other old lessons run on the guided engine under the same keys (saved progress kept; 10 lessons, 11 steps). Old links redirect to `/training/guide/{key}`. Lighting moved to v2 (settled 2026-12-21). Equipment category: scope vs v2 still to confirm (see [[training-v1-v2-split]]).
- [ ] 7. Reviewer pass over the whole v1 diff; fix findings; record. Done for 5b and 6b (2026-12-21); whole-diff pass still open.
- [ ] 8. Commit: owner says "commit" or at feature end. Before commit, check `git diff` for line-ending noise (Pint reportedly converted some touched files).
- [ ] 9. After deploy only: post the member Announcement (wording and steps in [[virtual-basic-training]], "Member notice"). Owner action in Filament.

## v2 slices (branch `feature/training-v2`, cut from `feature/virtual-basic-training`; plan approved 2026-12-21)
Spec: [[virtual-basic-training]] (V2 section). Split: [[training-v1-v2-split]].
- [x] 1. Server-side lesson quiz scoring. `TrainingLessons::submitLessonQuiz`, `LessonQuizResult`, answer key in `config/training.php` (`lesson_quiz`), route `training.quiz`, `SubmitLessonQuizRequest`. Passing sets `completed_at`. Migration `2026_12_21_120000` (quiz_score, quiz_passed_at) added, not yet run on the owner's local DB; run it there (after a backup) and on live. Committed next.
- [x] 2. Done 2026-12-21: content in the database + super-admin Filament editor. Details in [[virtual-basic-training]] (V2). Mixer step definitions stay in code. Owner check: open `/admin/training-lessons` as super-admin and try an edit (repeater, right-answer labels, publish toggle, drag order, light/dark, phone). Migration `2026_12_21_130000` to run locally and live.
- [x] 3. Done 2026-12-21 (branch `feature/training-v2-progress`, uncommitted): member hub quiz and passed dates; Filament `/admin/training-progress`, branch-scoped and read-only. Details and open checks in [[virtual-basic-training]] (V2). Not verified in a browser; no export.
- [x] 4. Done 2026-12-21 (branch `feature/training-certificates`, uncommitted): certificates, verify page, practical confirmation in Filament, quiz cooldown. Details and open checks in [[virtual-basic-training]] (V2). Owner checks: print preview, Filament actions, phone. Deploy: `php artisan migrate`.
- Later (after Audio Head content): lighting, setup, live sound, vocals.
- Owner checks for slice 1: migrate locally, then run the lesson quiz on `/training/guide/{guide}` in a browser (two-form flow not yet checked).

## Verification so far
- Pest `tests/Feature/Training`: 163 passed.
- Node `tests/js`: 47 pass, 6 skipped. Open check: `GuidePageTest` (run through Pest) asserts 0 skipped, so the skips must be resolved or explained before commit.

## Owner checks pending
- Browser and phone check: 360px, tablet, PC, light and dark (`/training`, `/training/orientation`, `/training/simulator`, `/training/guide/{guide}`).
- Your song (2026-12-21, free-play mixer, not a numbered slice; see [[virtual-basic-training]] V2): built and browser-checked with a synthetic WAV. Owner to test a real MP3 (Amazing Grace), on a phone, and judge the level by ear.
- Demo data (local only): Elias Thiel / member1@cogdasma.audio has orientation passed and parametric-eq done. Dev server: launch config `app-training` in `.claude/launch.json` (uncommitted).

## Audio Head content review (all `TODO review`)
- Orientation text and the 5 quiz questions (quiz may be too easy).
- Pass marks: orientation 70, lessons 60.
- Lesson score weighting: 70% steps, 30% questions.
- Gain safe zone -18 to -6 dBFS, 1 s hold.
- Feedback ring settings: 1250 and 630 Hz, margin 6 dB, Q at least 5, cut at least 6 dB, tolerances 5% and 10%.
- Spectrum-line vs boost-sweep method for finding the ring.
- Solo behaviour: in the sim, solo changes what the room hears; on an X32 solo normally goes to headphones.
- Practical pointer reveals the target channel.
- Achievement names and rules (`config/training.php`).
- Mixer layout (built from general knowledge; owner's reference image not supplied) and the fader law (unofficial OSC docs, unverified).
- Placeholder numbers in the 5b lessons: low cut 100-150 Hz, mud 200-500 Hz, harshness 2-4 kHz, feedback quick fix about -6 dB, Bus 1 as stage monitor.

## Remaining for owner
- Push and merge `feature/virtual-basic-training`.
- Migrate `lesson_progress` and `orientation_progress` live.
- Phone test; X32 reference image; Audio Head review (above).
- Full security-audit skill before deploy.
- Post the member announcement after deploy (task 9).

## Housekeeping (owner)
- Stray empty file `C:\Users\Loucho\scratch_edit.php` outside the repo: delete by hand (agent delete not allowed).

If it grows past 7 slices: already split into v1 (above) and v2 (see [[training-v1-v2-split]]).
