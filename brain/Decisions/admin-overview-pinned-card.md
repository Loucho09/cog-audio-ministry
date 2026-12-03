# Admin overview keeps Blade home with a Pinned card
Date: 2026-12-03
Status: accepted
Related: [[member-dashboard-b]], [[admin-dashboard]], prompt file `docs/admin-dashboard-prompt.md`

## Context
Admins need to see the current pins. The full admin home redesign is a separate task (prompt 2).

## Decision
- The admin home stays the existing Blade `/dashboard` (`dashboard-admin.blade.php`).
- It gets a small "Pinned" card showing the pins that admin can see.
- Not decided yet (prompt 2): "admin home location: Filament or Blade" and "Seen by data source". These will be decided with the recommended option during prompt 2.

## Why
A small card gives admins the pin view now without a redesign.

## Consequences
- The admin redesign waits for prompt 2 (`docs/admin-dashboard-prompt.md`).

Date: 2026-12-03
Link: [[member-dashboard-b]]
