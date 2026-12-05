# Simple UX kit (Phase 1 of [[simple-ux]])
Status: done, merged to local main (not pushed) (2026-12-01, branch `feature/simple-ux-kit`); owner check of /dev/kit pending
Phase: Simple UX v1
Goal: one small set of shared Blade parts that every later phase uses, so status, actions and steps look and read the same everywhere.
Users: member, branch-admin, super-admin (indirectly); the owner checks it on `/dev/kit`.
Rules: [[simple-ux-principles]] · Words: [[Glossary]]

## Screens / routes
- `GET /dev/kit` (name `dev.kit`): local environment only. Returns 404 when `APP_ENV` is not `local` (checked in the controller, so tests can switch env). No login needed locally. Shows every pill tone, action card variants, step tracker states, at 360px and wide, with the theme toggle.

## Parts
- `<x-status-pill tone="done|waiting|needs-you|info" :label="..." />`: icon + word + tone colour. Default word per tone from `lang/en/terms.php` when no label is given. Optional `size="sm"`. Icon is `aria-hidden`; the word is the accessible name.
- `<x-action-card>`: title, one line "what to do", optional pill, optional meta (time, place), and ONE main button slot (`action`) with 44px+ target. Optional `secondary` slot for a plain link. Flat card, 1px border, `rounded-console`.
- `<x-step-tracker :steps="[...]" :current="n" />`: 2-5 steps, each done / current / next, with icon + word (not colour only). Vertical on phones, horizontal from `sm`. `aria-current="step"`.
- `lang/en/terms.php`: glossary keys (things + statuses + tone words). Later phases switch labels to `__('terms.*')`.
- Tone colours (owner 2026-12-01, brand-only, no green/amber; see [[simple-ux-principles]]): Done = `primary`, Needs you = `accent`, Waiting = grey outline (`border`/`muted`), Info = grey fill (`text` low opacity). Reuse existing tokens; add a token in `resources/css/app.css` only if a tone fails AA contrast (then light + dark values). `signal` is never a status colour. Mono label text, 1px border, `rounded-console`.
- `x-tabler-icon`: add `circle-check`, `alert-circle`, `info-circle` (clock exists), copied Tabler SVG paths, no package.

## Data changes
None.

## Permissions
`/dev/kit` local only (404 elsewhere). No other routes.

## Tests (Pest)
- Each pill tone renders its icon and word; unknown tone fails loudly (exception) or falls back to `info` (decide in build; recommend exception).
- Action card renders exactly one main button.
- Step tracker marks done/current/next and `aria-current`.
- `/dev/kit` 200 when env is local, 404 when env is production/testing.
- `terms.php` has every key listed in [[Glossary]].

## Owner answers (2026-12-01)
1. Colours: brand-only set (above).
2. Glossary approved; return-condition labels Good / Missing a part / Damaged.
3. Runs before Phase 6 reports.
Build waits for: owner "training OK" → merge `feature/training-records` → owner OK on this plan.

## Out of scope
Changing any existing page (that starts in Phase 2). Replacing `x-duty-status-pill` (Phase 4 swaps it to the new pill). Tagalog file.

## Build notes (2026-12-01)
- Commits: 2c212c3 (brain docs), aa84f98 (slice 1), 65bc5bf + 796cd04 (slice 2), 10efe35 (slice 3), 150ba50 (slice 4), 2aeac07 (fix: pill tone classes purged by Tailwind, see [[tailwind-literal-class-names]]).
- Tone classes `.tone-base/.tone-done/.tone-needs-you/.tone-waiting/.tone-info` in `resources/css/app.css`, built from existing tokens (no new tokens). Waiting border uses `muted` because `border` is 1.2:1.
- Contrast on tint (light surface / light background / dark surface / dark background): done 5.23 / 4.69 / 6.97 / 7.51; needs-you 5.37 / 4.80 / 6.04 / 6.45; waiting 5.44 / 4.84 / 6.92 / 7.34; info 8.94 / 8.28 / 8.70 / 9.23. All at least 4.5.
- Step tracker round markers are a small exception to `rounded-console`; owner may flip.
- Reviewer: no must-fix in any slice.
- Tests: 105 SimpleUx tests pass. Full suite 1433 (1432 pass, 1 skipped) on 2026-12-01.
- How to check: run `php artisan serve` and `npm run build`, open http://localhost:8000/dev/kit, toggle the theme (light and dark), resize to 360px and wide.

Tasks: [[simple-ux-kit-tasks]]
