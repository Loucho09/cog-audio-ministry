# To do shows one row per item
Date: 2026-12-03
Status: accepted
Related: [[admin-dashboard-mix]], [[simple-ux-admin-inbox]], [[admin-overview-module]]

## Context
The earlier To do list showed one count per kind. Admins had to go elsewhere to act.

## Decision
- One row per pending application (Review), per claimed cover (Approve, POST from the home), per overdue loan (Remind).
- Grouped rows for empty spots (Open board), declined duties (Fill) and drafts (Finish).
- Max 5 rows per kind, then an "N more" row.
- The To do list looks 2 weeks ahead. The "Empty spots" number box counts this week only. Labels say which.

## Why
Each row can be finished with one button, as the owner asked. Grouped rows stop a long list of empty seats from filling the screen.

## Consequences
- Two different windows on one screen (2 weeks for To do, this week for the box). The labels must stay clear.
- `AdminTodo::for(User, ?Branch)` builds the rows; the view only renders them.

Date: 2026-12-03
Link: [[admin-dashboard-mix]]
