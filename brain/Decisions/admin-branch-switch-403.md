# Branch switch by ?branch=, 403 for another branch
Date: 2026-12-03
Status: accepted
Related: [[admin-dashboard-mix]], [[duty-ux-simple]], [[admin-home-blade]]

## Context
Super-admin needs to see one branch or all. A branch-admin may pass another branch id in the URL. The old behaviour ignored the parameter and showed the admin's own branch.

## Decision
- Super-admin switcher uses `?branch=ID`. Default is "All branches". "All" counts equal the sum of the branches.
- A branch-admin who asks for another branch gets 403 on the admin home and the week board (copy, send and assign too).

## Why
Ignoring the parameter hid a wrong link or a probing request. A 403 is clear and matches the rule that branch-admins see only their own branch.

## Consequences
- Old links with another branch id now fail for branch-admins. Intended.
- Scoping stays in `AdminOverview::branchFor` and `WeekBoard`, not in Blade or controllers.
- Tests cover 403 for both pages.

Date: 2026-12-03
Link: [[admin-dashboard-mix]]
