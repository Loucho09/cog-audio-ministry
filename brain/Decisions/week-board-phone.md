# Week board phone view: one service at a time
Date: 2026-12-03
Status: accepted
Related: [[admin-dashboard-mix]], [[duty-ux-simple]], [[admin-branch-switch-403]]

## Context
The week board is a card grid of all services. On a phone it needs sideways scrolling or long stacks, and the picker is hard to use.

## Decision
- Phone shows one service at a time. Service chips wrap; no sideways scroll.
- Default service: the one being assigned, else the first that needs someone, else the first.
- The picker keeps the server `pick` param. Reloading with the sheet open is fine. Only the name search runs on the client.
- Rules stay in `WeekBoard`.
- No "trained" mark: training skills are not linked to duty roles yet. Parked in [[Backlog]].
- Desktop board is unchanged (card grid, not a table).

## Why
One service at a time fits a phone screen. Keeping the rules on the server means the phone and PC cannot disagree.

## Consequences
- A "trained" mark needs a link between training skills and duty roles first.
- Desktop table is a separate later item.

Date: 2026-12-03
Link: [[admin-dashboard-mix]]
