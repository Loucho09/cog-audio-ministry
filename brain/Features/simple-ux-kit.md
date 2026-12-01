# Simple UX kit (Phase 1 of [[simple-ux]])
Status: planned (2026-12-01, awaiting owner OK)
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

Tasks: [[simple-ux-kit-tasks]]
