# Simple UX kit tasks (Phase 1)
Spec: [[simple-ux-kit]] · Umbrella: [[simple-ux]]
Branch: `feature/simple-ux-kit` (from `main`, after `feature/training-records` is merged)

Each slice: build → `php artisan test` → `./vendor/bin/pint --dirty` → `npm run build` → commit → reviewer → fix → commit → tick.

- [x] **Slice 1: tokens, icons, words (frontend-builder).** Done 2026-12-01: aa84f98 (tone classes from existing tokens, no new tokens; waiting border uses `muted` because `border` is 1.2:1; 3 icons; `lang/en/terms.php`; 40 tests). Reviewer: no must-fix.
- [x] **Slice 2: status pill + action card (frontend-builder).** Done 2026-12-01: 65bc5bf, fix 796cd04. Pill throws on unknown tone or size; action card has one main button slot and a secondary link slot. Reviewer: no must-fix.
- [x] **Slice 3: step tracker (frontend-builder).** Done 2026-12-01: 10efe35. Steps 2-5 with done / current / next, `aria-current`. Round markers are a small exception to `rounded-console` (owner may flip). Reviewer: no must-fix.
- [x] **Slice 4: `/dev/kit` page (fullstack).** Done 2026-12-01: 150ba50. `GET /dev/kit` (`dev.kit`), `DevKitController` 404 unless `app()->isLocal()`, noindex. Reviewer: no must-fix.
- [x] **Fix after slice 4 (2026-12-01): 2aeac07.** Status pill built `tone-{$tone}` dynamically, so Tailwind purged the classes and all pills were grey; now a literal class map plus guard test. Step tracker connector stops at the marker edge; aria-label and sr text added. See [[tailwind-literal-class-names]].
- [x] **Brain (brain-keeper):** spec status, [[simple-ux]] table, Roadmap line, decision note status. Done 2026-12-01 (see [[simple-ux-kit]], [[simple-ux]], [[Roadmap]]).

## Blocked
(none)
