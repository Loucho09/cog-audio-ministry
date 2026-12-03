# Seat chips: no red outside covers (PC and tablet)
Date: 2026-12-03
Decided by: Claude, per the owner's earlier pick of follow-up #1 ([[admin-dashboard-mix]]).
Status: accepted (branch `feature/admin-dashboard-mix`, not merged)

## Decision
- On PC and tablet, the week board seat chips for declined and empty seats use the blue dashed "Assign" style from the phone board: `border-dashed border-primary bg-primary/5`, text `text-primary-dark` / `dark:text-primary`.
- Red is used only for cover states (see [[admin-red-only-covers]]).
- Icon and word still tell the states apart, so colour is not the only cue.

## Why
- Red on empty seats made every gap look like an alarm, and it clashed with the phone board.
- One seat style on all sizes keeps the admin screens consistent ([[week-board-phone]]).

## Links
- [[admin-red-only-covers]]
- [[week-board-phone]]
- [[admin-dashboard-mix]]
- Backlog: [[Backlog]] (item 1 done)
