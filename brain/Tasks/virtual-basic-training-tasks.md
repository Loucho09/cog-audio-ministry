# Virtual basic training: tasks
Spec: [[virtual-basic-training]]. Split: [[training-v1-v2-split]]. Branch: `feature/virtual-basic-training`. All work uncommitted; the owner commits after checking the diff.

The first plan (7 tasks, 2026-12-21) is replaced by the slices below.

## v1 slices
- [x] 1. Orientation backend and gate: `orientation_progress` table, orientation routes, `TrainingLessons` orientation methods, 403 `OrientationRequiredException`. No grandfathering.
- [x] 2. Orientation UI at `/training/orientation`, Stage 2 locked until passed. Review fixes: null-safe redirect, DB transaction + `lockForUpdate` for first-write races, `complete()` gated in the service.
- [x] 3. Mixer simulator at `/training/simulator` (`resources/js/training/mixer/`: dsp, model, ui; pure model with setParam events).
- [x] 4. Guided engine at `/training/guide/{guide}` (`guide/engine.js`, `ui.js`). Parametric EQ guide = lesson 7. Review fixes: auto-advance for already-true steps, per-frame cost, wheel and keys, tanh audio clamp.
- [x] 5a. Three guided lessons: mixer-basics, gain-staging, feedback-killer (new step types `meterPeak`, `ring`, `heard`; simulated ring; RING light).
- [x] 6. Training dashboard at `/training`: `TrainingLessons::dashboard()`, 8 achievements, certificate placeholder note only.
- [x] 6b. Member-home training banner at `/dashboard` (owner ask 2026-12-21: notice it). Commit `01fdd587` on branch, not pushed. Same access check as `/training`; admins excluded.
- [ ] 5b. Move Mic technique, Signal flow and the other old lessons onto the new system. Add Lighting and Equipment categories (scope vs v2 to confirm, see [[training-v1-v2-split]]). Open decision: Lighting is listed in both this task and the v2 list; owner to confirm which one.
- [ ] 7. Reviewer pass over the whole v1 diff; fix findings; record.
- [ ] 8. Commit: owner says "commit" or at feature end. Before commit, check `git diff` for line-ending noise (Pint reportedly converted some touched files).
- [ ] 9. After deploy only: post the member Announcement (wording and steps in [[virtual-basic-training]], "Member notice"). Owner action in Filament.

## Verification so far
- Pest `tests/Feature/Training`: 163 passed.
- Node `tests/js`: 47 pass, 6 skipped. Open check: `GuidePageTest` (run through Pest) asserts 0 skipped, so the skips must be resolved or explained before commit.

## Owner checks pending
- Browser and phone check: 360px, tablet, PC, light and dark (`/training`, `/training/orientation`, `/training/simulator`, `/training/guide/{guide}`).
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

## Housekeeping (owner)
- Stray empty file `C:\Users\Loucho\scratch_edit.php` outside the repo: delete by hand (agent delete not allowed).

If it grows past 7 slices: already split into v1 (above) and v2 (see [[training-v1-v2-split]]).
