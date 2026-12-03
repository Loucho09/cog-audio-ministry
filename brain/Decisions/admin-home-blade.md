# Admin home is the Blade /dashboard page, not a Filament page
Date: 2026-12-03
Status: accepted. Landing part OBSOLETE 2026-12-03: admins now land on `/admin` after login, see [[admins-land-on-admin]]. The `/dashboard` overview part still holds (shared with `/admin` via `AdminHome`).
Related: [[admin-dashboard-mix]], [[admin-dashboard]], [[auth-dashboard-redirect]], [[member-home-layout]]

## Context
The admin home was a Filament dashboard. The owner's mockups need a sidebar (PC), icon rail (tablet), bottom menu (phone), pinned card and mono number boxes.

## Decision
The admin home is the Blade `/dashboard` page (view `dashboard-admin`). Admins land on `/dashboard` after login (`HomeRedirect`). `/admin` (Filament) stays reachable through an "Admin panel" link. Filament resources are unchanged.

## Why
Our own layout (sidebar, rail, bottom menu, tokens, Alpine) matches the mockups. Filament's chrome would fight them.

## Consequences
- One layout system for member and admin home, built from the same partials.
- Filament list and edit screens keep their look.
- The admin home has no Filament widgets; the old cards stay in the Blade view.

Date: 2026-12-03
Link: [[admin-dashboard-mix]]
