# Blue to-do card uses the button token
Date: 2026-12-03
Status: accepted
Related: [[member-dashboard-b]], [[primary-dark-contrast-token]], [[dark-palette-navy]]

## Context
White text on the `primary` token fails contrast in dark mode.

## Decision
The blue to-do card uses the `button` token (#0369A1), not `primary`.

## Why
`button` keeps white text at AA contrast in both themes.

## Consequences
- The card colour differs slightly from `primary`. This is intended.

Date: 2026-12-03
Link: [[member-dashboard-b]]
