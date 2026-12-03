# "I can't" opens the reply panel
Date: 2026-12-03
Status: accepted
Related: [[member-dashboard-b]], [[duty-swaps]], [[duty-ux-simple]]

## Context
"I can't" could decline the duty directly. That would skip the ask-for-cover flow.

## Decision
- "I can't" links to the existing reply panel (`#reply-heading`) instead of declining directly.
- The "Return" gear action goes to the scan page, because returning gear needs a condition choice.

## Why
Keeps the cover request flow intact. A return needs a condition choice, which only the scan page offers.

## Consequences
- Declining a duty takes one extra step through the panel.

Date: 2026-12-03
Link: [[member-dashboard-b]]
