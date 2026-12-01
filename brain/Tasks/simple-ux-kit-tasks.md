# Simple UX kit tasks (Phase 1)
Spec: [[simple-ux-kit]] · Umbrella: [[simple-ux]]
Branch: `feature/simple-ux-kit` (from `main`, after `feature/training-records` is merged)

Each slice: build → `php artisan test` → `./vendor/bin/pint --dirty` → `npm run build` → commit → reviewer → fix → commit → tick.

- [ ] **Slice 1: tokens, icons, words (frontend-builder).** Tone classes from existing tokens (primary / accent / grey); new CSS variable (light + dark) only if a tone fails AA contrast; 3 icons added to `components/tabler-icon.blade.php`, new `lang/en/terms.php`, test that every glossary key exists. (~5 files)
- [ ] **Slice 2: status pill + action card (frontend-builder).** `components/status-pill.blade.php`, `components/action-card.blade.php`, Pest view tests for both. (~4 files)
- [ ] **Slice 3: step tracker (frontend-builder).** `components/step-tracker.blade.php` + tests. (~2 files)
- [ ] **Slice 4: `/dev/kit` page (fullstack).** Route in `routes/web.php`, small `DevKitController` (404 unless local), `resources/views/dev/kit.blade.php` with every variant, test for 200 local / 404 otherwise. Playwright screenshot at 360px and 1280px, light and dark. (~4 files)
- [ ] **Brain (brain-keeper):** spec status, [[simple-ux]] table, Roadmap line, decision note status.

## Blocked
(none)
