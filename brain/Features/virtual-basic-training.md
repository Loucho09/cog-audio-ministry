# Virtual basic training
Status: in progress (v1 slices 1-6b and 5b built on `feature/virtual-basic-training`; commits 606d0f58 to c2555809, slice 5b committed after this note; not pushed; whole-diff reviewer pass, owner checks and Audio Head content review pending)
Phase: post-launch add-on to Phase 6 (see [[training-records]]); does not block `release/v1`
Split: v1 is this note. v2 (admin and records) is in [[training-v1-v2-split]]; v2 plan and status in the "V2" section at the end.
Goal: every member can learn the basics of audio by doing, on their phone. Short lessons, each with a hands-on simulator or guided step, like the owner's reference video "help me stop the feedback" (find the ring on an EQ, drag a notch onto it, pause when the ringing drops).
Users: member. Visitors and applicants: no access (owner, 2026-12-21). Admins see the same as members. No editor in v1.

## Decisions
1. **Members only, behind `auth` and `verified` middleware.** No public pages, no SEO. Open check: the app does not implement `MustVerifyEmail` (see [[Backlog]]), so confirm what `verified` does on these routes before launch.
2. **Progress per member per lesson** (`lesson_progress`). Lessons are global; progress belongs to the user and carries `branch_id` copied from the user, for reports later.
3. **v1 lessons and text live in code**: `config/training.php` (steps, guides, pass marks, achievement rules) and `lang/en/training.php` (text). No Filament editor in v1. Partly superseded for v2 by [[training-v1-v2-split]] (content moves to DB + Filament).
4. **Simulators use the Web Audio API and plain JS modules**, no new packages. Respect reduced motion. The quiz works without audio.
5. **No automatic `training_records`.** Trainer sign-off stays a human action in Filament.
6. **Content review:** numbers and advice (EQ ranges, gain targets, pass marks) must be checked by the Audio Head before launch. Placeholders are marked `TODO review`. Never invent church-specific practice.
7. **Orientation gate (2026-12-21):** practical lessons unlock only after the orientation is passed. Locked access returns 403 (`OrientationRequiredException`). Applies to all members, no grandfathering.

## Lessons
- 11 steps: the orientation plus 10 lessons (see `config/training.php`).
- Free-play mixer at `/training/simulator` (X32-style layout, built from general knowledge; the owner's reference image was not supplied).
- **Mixer look (2026-12-22, commit cebe0962, PR Loucho09/cog-audio-ministry#102, open, not merged):** PC (1024px and up) layout from an owner sketch: knob cards in one row (CONFIG | GATE + DYNAMICS with BUS SENDS under both | EQUALIZER), then the full-width screen card (EQ graph capped at 16rem), then the fader strips. Phone and tablet unchanged. Cards: `mx-sec-cfg`, `mx-sec-gate`, `mx-sec-dyn`, `mx-sec-sends`, `mx-sec-wide`. Strip meters green/yellow/red, owner-approved exception to the no-green rule: [[mixer-meter-green-exception]]. MUTE keys red-tinted, CLIP lamps clearer red when off. Guided lessons get the same layout. Checked: 124 simulator/song/guide/training Pest tests, Pint, Vite build, browser at 1366, 1200, 1024, 375. Not checked: play-to-pause icon with a real song; full suite.
- Guided engine at `/training/guide/{guide}`. All 10 lessons run on it (5b, 2026-12-21), same keys; saved progress kept. Old links redirect to `/training/guide/{key}`. Titles: 'Feedback: the quick fix', 'Gain for singers', 'EQ: mud and harshness' (beginner twins, summaries say 'Start here'); the older guided ones say 'Next level'. New step types: `meterPeak`, `ring`, `heard` (`settle()`: replay sets exactly those channels open; `heard {only:false}` = at least these channels heard).
- ~~Still on the old list (Mic technique, Signal flow and the other old lessons)~~ Done in 5b (2026-12-21). Lighting is v2 (settled 2026-12-21, see [[training-v1-v2-split]]).
- Coming soon (listed only): monitors, in-ear mixes, livestream audio, recording.

## Screens / routes
- `GET /training` (`training.index`): member training dashboard (see below).
- `GET /training/orientation`: orientation pages. Later stages stay locked until it is passed.
- `GET /training/simulator`: free-play mixer.
- `GET /training/guide/{guide}`: guided lesson engine.
- `POST` orientation read and quiz routes (`training.orientation.read`, `training.orientation.quiz`), throttled.
- `POST` lesson complete (`training.complete`, throttled, as in the first spec). Confirm the path in `routes/web.php`.
- `GET /dashboard` (member home): prominent training banner at the top. Data from `TrainingLessons::dashboard()` via `DashboardController`. Shown only to accounts that pass the same check as `/training`; admins never see the member home. States: not started (NEW tag, "Start training" to orientation); in progress (stage line, %, "N of 11 steps", progress bar, "Continue training"); all done (banner hidden). No dismiss button (revisit if annoying). Hooks: `data-training-banner`, `data-training-banner-link`. The small "Basic training" card (`data-basic-training`) stays lower on the page.
- Replaced by the guide route: the earlier `GET /training/{lesson}` show page.

## Data changes
- `lesson_progress` (migration `2026_12_21_100000`): `user_id` (FK cascade), `branch_id` (FK, from user), `lesson` string 40, `best_score` tinyint 0-100, `completed_at` nullable, timestamps. Unique (`user_id`, `lesson`).
- `orientation_progress` (migration `2026_12_21_110000`): per-member orientation progress. See the migration for columns.
- No change to `users` or `training_records`.

## Permissions
Member reads lessons and writes only own progress (`LessonProgressPolicy`). The user comes from the session, never from input. Lesson and guide keys are validated against the config. The orientation gate is enforced in the `TrainingLessons` service (`complete()` included), not only in the UI.

## Training dashboard
- `/training` is the member's dashboard. All numbers come from `TrainingLessons::dashboard(User)`; the view only shows them.
- Steps: orientation (passed) plus each lesson (done) = 11. The percent rounds down, so it shows 100 only when every step is done.
- Overview card: stage, progress bar (`role="progressbar"`) and one main button: Start training (fresh), Continue training (`continueUrl`) or Open the mixer (all done). Side panel: assessment scores.
- Orientation card and lessons, grouped Completed / In progress or next / Pending. Locked lessons are greyed, show the reason and have no link.
- Achievements: 8, computed from progress (no table). Rules in `config/training.php`, wording TODO review.
- Certificate: "coming soon" note only, no download (certificates are v2).
- "Perfect score" counts lesson best scores only. A 100% orientation quiz does not earn it.
- Layout: phone 360 is one column; tablet 768 is two columns; PC uses a 4+2 grid. Light and dark use tokens only.
- The member-home card shows no percentage, so it cannot disagree with the dashboard.

## Known limits
- Lesson scores and lesson quiz answers are client-supplied (self-study). They must never feed certificates, reports or `training_records`. v2 scores server-side.
- The orientation quiz has no cooldown beyond the route throttle.
- The orientation gate applies to all members, with no grandfathering.
- Resume restores ranged controls at mid-range, not the saved values.
- The coach panel covers up to 45% of phone height.
- The feedback ring lags about 1 s after a jump-scroll.
- Mixer: main L/R meters are mono, no pan, no bus master knobs, no gate key or mode, no soft knee.
- Fader law comes from unofficial OSC docs and is not verified.
- No cooldown on the orientation quiz (see above); lesson quiz questions may be too easy (TODO review).
- `/my/{page}` menu pages also load full training progress (small extra cost).

## Member notice (after deploy only)
Owner ask 2026-12-21: members must notice the training in the dashboard. Post only once the release with `01fdd587` is live. Post an Announcement in Filament (`/admin/announcements`): audience "All branches", tick "Also email members", pin it. See [[announcements]].
- Title: Virtual Basic Training is now open
- Body: Every member can now learn the basics of audio on their phone. Open Basic training on your home screen, read the short orientation, pass the quiz, then practise on a real-looking mixer with a coach showing you each step. Each lesson takes about 5 to 8 minutes. Practise here first, before you touch the equipment on a service day.

## V2 (admin and records)
Plan approved 2026-12-21; branch `feature/training-v2`. Split and slices: [[training-v1-v2-split]], [[virtual-basic-training-tasks]].
- **Lesson quiz scoring (slice 1, done):** `TrainingLessons::submitLessonQuiz(User, key, answers)` returns `LessonQuizResult` (score, passed, correct, total). Route `POST /training/{lesson}/quiz` (`training.quiz`, auth, verified, throttle 30/min). Answer key is server-only in `config('training.lesson_quiz')` (all 10 lessons; removed from lang). Requires exactly N answers keyed 0..N-1.
- **Lesson DONE rule:** a passing server-scored quiz sets `completed_at`. `complete()` stores only the self-study practice `best_score` and no longer completes a lesson. Existing completed rows stay done (grandfathered). Hub shows the quiz score when there is no practice score.
- **Data:** migration `2026_12_21_120000` adds nullable `lesson_progress.quiz_score` and `quiz_passed_at` (additive). Not yet run on the owner's local DB; must run on live.
- **Content in the database (slice 2, done 2026-12-21):** tables `training_lessons` (key unique, title, summary, minutes, position, published) and `training_quiz_questions` (FK cascade, position, question, options JSON, `correct_index` server-only, active). Migration `2026_12_21_130000` is schema only. Rows come from the idempotent `TrainingContentSeeder`: it runs when the super-admin opens the lesson list, or by hand `php artisan db:seed --class=TrainingContentSeeder --force` (optional; code defaults still work). Per key, DB rows win over code defaults. Unpublished lessons are hidden from members (hub, banner, percent, achievements, 404 on guide and quiz); saved progress is kept. Lesson numbers follow position, so unpublishing does not renumber.
- **Editor:** Filament "Training lessons" (Gear & Training group), super-admin only (policy denies others; no create or delete). Publish toggle and drag reorder on the list; edit form with 1-8 questions, 2-5 options each, right-answer select, active toggle. Publishing needs at least one active question (`TrainingLessons::setPublished`). Service: `updateContent`, `questions`, `questionsVersion` (HMAC). The quiz form carries a hidden version, so a quiz submitted after an edit comes back unscored ("questions were just updated").
- **Rules:** plain text, trimmed, no duplicate options. Editing never touches `lesson_progress`; changed answers count for future attempts only. Stays in code: mixer step definitions and predicates, guide coach text, simulator setup, orientation content (later slice), lesson creation (needs a code guide).
- **Verified 2026-12-21:** full suite 3847 passed, 3 skipped, 0 failed. Browser as member: hub shows 10 lessons, quiz form has the hidden version, no `correct_index` in the page, `/admin/training-lessons` redirects a member to the dashboard. **Not verified:** the Filament editor in a browser (repeater, live right-answer labels, toggle flip-back, drag reorder, light/dark, phone).
- **Deploy:** `php artisan migrate` (new tables, plus the slice 1 `lesson_progress` columns).
- **Limits:** guessing is cheap (3 questions x 3 options), so certificates need an attempt cooldown (slice 4). Lesson page two-form flow not yet checked in a browser.
- **Scoring limit:** the server cannot verify mixer actions (browser only). Certificates never claim the simulator proved anything. Slice list: see the split note and tasks file (no copy here).
- **Your song (2026-12-21; free-play mixer only, not in guided lessons):** the member picks an audio file on their own device. It is never uploaded (no route, no form): a blob URL plays on an `<audio>` element (MediaElementAudioSourceNode) through one chosen channel's real strip (default ch 14 Track) into Main, then the shared master, limiter and ceiling. `model.setExternalInput(i, db|null)` feeds the measured RMS (about 43 ms, not peak) into that channel's input meter, so meters, clip, gate and compressor react. Gain staging = gain minus `LINE_REF_GAIN` (30), so the default plays at file level. Limits: 25 MB, 10 min (checked on durationchange), audio/* type with extension fallback, friendly errors. Pure helper `resources/js/training/mixer/song.js` (`songFileProblem`, `songLengthProblem`) with node tests.
- **Verified 2026-12-21 (browser measurement, synthetic WAV):** Main fader -4.8 dB gave -4.4 dB measured; gain steps of 5 dB gave 5 dB; channel fader -16 dB gave -16 dB; fader to bottom gave silence; own-song loop at fader -16 dB gave -16 dB at output; panel fits 375px.
- **Not verified:** a real MP3 of Amazing Grace, iOS Safari routing, by-ear quality, screen reader, the try/catch error path, light and dark mode.
- **Audio realism audit (2026-12-21):** the Main path follows the controls like a desk (see above). Gaps are listed in [[Backlog]] under "Your song": only Main is audible, feedback is a steady sine, sources are synthetic, no pan or stereo, sim solo changes what the room hears, and the song sits about -18 dB below file level (safety master 0.12).
- **Real channel strip for songs (2026-12-22, owner: every control must sound like the real world):** a song channel now has a preamp that clips at 0 dBFS and a gate and compressor that work on the song's own samples (`dynamics.worklet.js`, an AudioWorklet; `realStrip()`/`plainStrip()` in `ui.js`). Before, both followed the 60 fps meter loop: 20 to 50 ms late, and blind to the EQ. The meters show what the worklet reports (`setExternalInput(i, db, strip)`). Practice sounds and guided lessons keep the model's gate and compressor; an old browser without AudioWorklet does too. A gate now opens in gain, not in dB. The shared soft clip in `audio.js` is clean up to 0.3 (was 2% distortion on loud songs), same ceiling.
  - Practice sounds are silent on every channel while a song is on the desk, playing or paused; Stop brings them back (owner, 2026-12-22).
  - Measured in Chromium on the real page: EQ, low cut, gain and faders within 0.3 dB of the expected value; compressor attack 10/50/120 ms reaches 63% of its reduction at 12/52/112 ms; song treble flat to 16 kHz (was -13 dB at 14.5 kHz).
  - Still different from a desk: sends only move the bus meters (monitors are not heard), no pan or stereo parts, solo is solo-in-place, songs play softly (master 0.12). Not verified: iPhone Safari, by-ear check.
- **The knobs follow the song (2026-12-22, owner: "I tried to adjust all the knobs and EQ and nothing changed"):** measured cause: a one-file song plays on ch 14 while the desk stayed on ch 1, so every knob changed a silent channel (0 dB change in all 8 bands); and gate, dynamics and low cut start OFF, so their knobs did nothing. Now, in free play only (guided lessons are unchanged):
  - Loading a song, changing "Play it on" and Reset select a channel that carries the song (`selectSongChannel()` in `ui.js`).
  - Turning a gate, dynamics or low-cut knob switches that section on (`turn()` in `ui.js`, `sectionSwitch()` in `model.js`). A real desk does not do this; the owner wants every knob to be heard. The ON key still switches it off.
  - While a song is on the desk, a line beside the channel name on the mixer screen says which channel the knobs change, or that the song is not on that channel and which ones to pick (`song.target_on`, `song.target_off`).
  - Measured after the fix (Chromium, real page, full song and 6 parts): gain, all 4 EQ bands, low cut, gate and compressor each change the song on its own channel. As on a real desk, EQ Freq and Q are heard only when that band's Gain is not 0. Bus sends still only move the bus meters.
- **Owner v2 idea:** admin-uploaded practice songs, parked in [[Backlog]] (member files stay never uploaded).
- **Progress views (slice 3, DONE 2026-12-21, branch `feature/training-v2-progress` cut from `feature/training-v2`, uncommitted):** no migration (reads `orientation_progress`, `lesson_progress`, `users`). `User` uses `BelongsToBranch` (local scope only, no global scope).
  - **Verified 2026-12-21:** full agent run 3861 passed earlier; Training and Admin suites 1055 passed; service queries run read-only on the dev MySQL 8 (super-admin 17 rows, branch-admin 5, no SQL errors); branch and filter tampering and crafted Livewire calls tested.
  - **Not verified:** filters with unpublished lessons on MySQL; the name-sort tie-breaker on MySQL.
  - Member hub: the score panel adds "Quiz N%, passed <date>" (or "not passed yet") per lesson and "Passed <date>" under the orientation quiz. `progressFor()` now also returns `quiz_passed_at`.
  - Admin page `/admin/training-progress` (Filament page `TrainingProgress`, Gear & Training, read-only). One row per account with the `member` role: name, branch (super-admin), orientation (not started / N of 6 read / passed + best), lessons done X of Y, quizzes passed, last training, status pill. Filters: branch (super-admin only), status. Search by name, sort by last training (default, newest first). Summary boxes: members, started, finished, average % (hub percent rule, follows the branch filter). "View" modal: per published lesson practice best, quiz score, done date. No edit, delete, bulk or export.
  - Module: `App\Services\TrainingProgressReport` (`members(viewer, ?branchId, ?status): Builder`, `row(User): array`, `summary(viewer, ?branchId): array`, `detail(viewer, member): array`). Aggregates are correlated subqueries (query count flat with members, tested). Totals = published lessons only, like the hub. Status: not started = no orientation row and no saved published lesson; finished = orientation passed and every published lesson done; else in progress.
  - Scope: `User` now uses `BelongsToBranch` (`User::visibleTo`), so the branch rule is the same central scope as other models. Policy `LessonProgressPolicy::viewAny` = `hasAdminAccess()`; members are redirected away from `/admin`, guests to login.
  - **Privacy:** members' results are shown only to the admins of their own branch and to the super-admin. A branch id from another branch (filter tampering or a crafted Livewire call) gives no rows and no detail. No export in this slice.
  - Not verified: the page in a browser (light/dark, phone, modal layout).
- **Certificates and quiz cooldown (slice 4, DONE 2026-12-21, branch `feature/training-certificates` cut from `main`, uncommitted):** no change to `users`. Additive migrations `2026_12_21_140000` (`training_practical_confirmations`, `user_id` unique) and `2026_12_21_150000` (`training_certificates`: `user_id` unique, snapshot of name, branch and lessons count, `code`, `revoked_*`). Deploy: `php artisan migrate` adds both tables.
  - Eligibility (`App\Services\TrainingCertificates`): orientation quiz passed, every published lesson quiz passed (server-scored), practical confirmed by an admin. The certificate text says exactly that and that mixer practice is unchecked self-study. Nothing claims the simulator proved anything.
  - `confirmPractical`: nobody confirms their own. Branch-admin only for plain members of their own branch. Super-admin for anyone else (branch-admin, other super-admin), never self (checked in the service because `Gate::before` skips policies).
  - `issueIfReady`: automatic, in any order, after a quiz pass, a confirmation, or opening `/training/certificate` (deliberate and idempotent).
  - `certificateFor`: code is 12 characters from a 32-character unambiguous alphabet via `random_int`, shown XXXX-XXXX-XXXX.
  - `revoke`: super-admin only, reason required, PERMANENT (`user_id` unique, no re-issue). Reinstate is not built (see [[Backlog]]).
  - Public `GET /verify/{code}`: throttle 20/min, noindex meta and `X-Robots-Tag`, `no-store`. Shows only name, branch, issue date, lessons count, valid or revoked. Unknown and malformed codes return the same 404. `robots.txt` disallows `/verify/`.
  - Audit: `SecurityEvents` `training_practical.confirmed` and `training_certificate.revoked` (certificate id only, never the code).
  - Member: `/training/certificate` (own only, print-friendly landscape). Link on the hub and member home only when ready or issued.
  - Admin: `/admin/training-progress` gains a Certificate column (not yet / ready for practical / issued / revoked), a Confirm practical action (note optional) and a super-admin Revoke.
  - Quiz cooldown (`TrainingLessons`): per user per quiz, not per IP. 60 s after a fail; 5 fails in an hour waits out the hour; a pass clears it. Locked with `Cache::lock` so parallel submits cannot race (database cache driver needs the `cache_locks` table). Failed attempts show only "Not passed yet" and the pass mark. No right-answer count anywhere.
  - **Verified 2026-12-21:** full suite 3915 passed, 3 skipped, 0 failed; reviewer run, findings fixed.
  - **Not verified:** print layout in a browser (one-page landscape fit, `:has()` ancestors, dark-mode printing); phone and tablet look; Filament actions in a browser. A lock timeout shows the member a 500 (see [[Backlog]]).

Tasks: [[virtual-basic-training-tasks]]. Decision: [[training-v1-v2-split]].
