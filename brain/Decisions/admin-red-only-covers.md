# Red only for cover states on the admin home and board
Date: 2026-12-03
Status: accepted
Related: [[admin-dashboard-mix]], [[homepage-console-brand]], [[simple-ux-principles]]

## Context
Red is the brand's live and alert colour. Too much red on the admin screens made every empty spot look urgent.

## Decision
- On the admin home and the week board, red (live tokens) is used only for cover states.
- Empty spots use primary and border colours.
- Overdue gear uses bold text.
- "View site as visitor" wording matches Filament.

## Why
Red should mean "someone needs to act now" on one kind of item. Empty spots are normal planning work.

## Consequences
- The PC/tablet `x-seat-chip` may still show empty spots in red. Parked in [[Backlog]].

Date: 2026-12-03
Link: [[admin-dashboard-mix]]
