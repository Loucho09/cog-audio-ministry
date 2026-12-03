# Admins land on /admin after login
Date: 2026-12-03
Status: accepted. Supersedes the landing part of [[admin-home-blade]].
Related: [[admin-panel-restyle]], [[admin-dashboard-mix]], [[auth-dashboard-redirect]]

## Decision
- After login, admins (branch-admin, super-admin) go to `/admin` (Filament). `HomeRedirect::url` is the one place that decides this.
- `/dashboard` stays reachable for admins and shows the same overview, built from `App\Services\AdminHome`.
- Members who open `/admin` are redirected to `/dashboard` with "That area is for admins."
- All old Filament home widgets stay, below the overview, with the same visibility rules.

## Why
The owner wants one admin home inside the panel they already use for lists and edits. The overview is now shared, so the two entry points show the same data.

## Consequences
- `/dashboard` admin view and `/admin` home render the same partials (`partials/admin-home/main`).
- Branch scoping is unchanged: it lives in `AdminOverview` and the `visibleTo` scopes.
