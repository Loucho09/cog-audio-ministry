# Read-only AdminOverview module, no activity table
Date: 2026-12-03
Status: accepted
Related: [[admin-dashboard-mix]], [[admin-home-blade]]

## Context
The admin home shows counts, services this week and recent activity. An activity table would need writes on every action.

## Decision
`App\Services\AdminOverview` is read-only. It builds recent activity from existing timestamps: `responded_at`, `claimed_at`, `decided_at`, applications `created_at`, loans `borrowed_at` and `returned_at`. Only first names are shown. Sort: time descending, then kind, then id (stable).

## Why
No new table and no schema change. The owner asked for activity without a log. First names keep the list short and private on a shared screen.

## Consequences
- Activity shows only what the timestamps record (for example, a decline shows as "can't", not the reason).
- Adding a new activity kind means adding a timestamp source in the module.
- The module is the only place that scopes the data (through `visibleTo`).

Date: 2026-12-03
Link: [[admin-dashboard-mix]]
