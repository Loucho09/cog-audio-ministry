# App redesign V14: choices made during the unattended run
Date: 2026-12-07
Status: for owner review
Related: [[app-redesign-v14-mix]], [[app-redesign-v14]], [[app-redesign-v14-tasks]]

The owner asked (2026-12-07) to finish all remaining V14 slices without stopping. Rule: take the recommended option, or the plainest and safest one. Every such choice is listed here. Anything that needs deleting files, a schema change, a new package, or touching auth/roles/permissions is skipped and listed under "Needs owner" in [[Backlog]].

| # | Slice | Choice | Why |
|---|---|---|---|
| 1 | run | Commit after each slice (the owner's brief for this run overrides the "leave uncommitted" rule). Never merge, never push. | Owner brief 2026-12-07. |
| 2 | run | The CLAUDE.md "Brand and content" pointer line is NOT edited. The V14 brief says "ask me before editing CLAUDE.md". Listed as Needs owner. | Plainest and safest: the decision note already records the change. |
| 3 | run | Screenshots + console + 360px sideways-scroll check use a new script `tests/e2e/v14_shots.py` (Python Playwright, already installed; no new package). Shots run with reduced motion so entrances are settled. | Reuses the existing e2e setup from `release_sweep.py`. |
| 4 | run | The "Taste Skill" (`design-taste-frontend`) named in the brief is not installed. Direction is checked against the reference PNGs and the mix decision instead; the `web-design-guidelines` skill runs in final QA. | No new tools without asking. |
| 5 | S2a | "Duties" has no own route: links to `dashboard#duties-heading` (same anchor as the old menu). | No new routes. |
| 6 | S2a | Search and help buttons left out of the top bar: no search feature or help page exists. | A button that does nothing misleads. |
| 7 | S2a | Roster link keeps the existing label "Week board". | Matches tests and admin shell. |
| 8 | S2a | Admin links use the same `canAccessPanel` check as the old nav. | No permission changes. |
| 9 | S2a | Phone user menu is a bottom sheet with a theme row (the rail with the toggle is hidden on phones). | Spec: sheets on phones. |
| 10 | S2a | Unread dot = LIVE red, first count from `LiveNotices::page()` (no extra query). | Same as the bell. |
| 11 | S2a | Old `layouts/navigation.blade.php` and `partials/member-b/menu.blade.php` are unused but kept (no deletes). Needs owner. | No deleting files. |
