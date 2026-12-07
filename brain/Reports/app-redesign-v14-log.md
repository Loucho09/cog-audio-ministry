# App redesign V14 — progress log
Spec: [[app-redesign-v14]] · Tasks: [[app-redesign-v14-tasks]] · Decision: [[app-redesign-v14-mix]]

## 2026-12-07 07:25 — S1 decision + tokens
Changed:
- `brain/Decisions/app-redesign-v14-mix.md` new decision (accepted)
- `brain/Decisions/card-style-and-section-rhythm.md`, `admin-home-design-lock.md` marked superseded for app pages
- `resources/css/tokens.css` radius, shadow (light + dark), motion tokens
- `tailwind.config.js` `rounded-card/inner`, `shadow-card/lift`, `duration-fast/base/slow`, `ease-out-soft`
- `brain/Features/app-redesign-v14.md`, `brain/Tasks/app-redesign-v14-tasks.md` spec + slices
Branch: `feature/app-redesign-v14` (from feature/dashboard-redesign 617b4e2).
Next: S2 shared components, after owner OK.
Tests: 2212 (2210 pass, 2 skip). Build OK. Committed.
Need from owner: OK on tokens; OK to edit CLAUDE.md "Brand and content" line.

## 2026-12-07 14:05 — S2a app shell (member layout)
Changed:
- new `components/app-shell`, `pill-nav`, `icon-rail`, `bottom-tabs` (top bar, sliding pill nav, 64px rail, phone tabs + raised Scan)
- `layouts/app.blade.php` uses the shell; `dashboard.blade.php` drops the old member-b bottom menu
- `tabler-icon` new icons; `lang/en/terms.php` `shell.*` strings
- `tests/e2e/v14_shots.py` screenshot + console + 360px check script
Tests: 2212 (2210 pass, 2 skip). Build OK. Pint OK. Playwright member + branch-admin: 0 problems. Committed.
Choices: see [[app-redesign-v14-auto-choices]] #5-#11.
Next: owner-reported admin nav bug (3 different admin menus) before S2b.
