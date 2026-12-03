# Only live announcements can be pinned
Date: 2026-12-03
Status: accepted
Related: [[member-dashboard-b]], [[announcements]], [[pin-one-per-scope]]

## Context
A draft or scheduled post could replace a live pin. The reviewer found this.

## Decision
- Only a published (live) announcement can be pinned.
- The Filament form validates this up front.
- Already-pinned records skip this rule, so editing an expired pinned post still saves.
- An expired pin keeps `is_pinned = true`. Members do not see it, and the next pin replaces it.

## Why
A pin must show something members can read now. Skipping the rule for already-pinned rows avoids blocking edits to an old post.

## Consequences
- Expired pins stay flagged in the database (see Backlog item on clearing them).

Date: 2026-12-03
Link: [[member-dashboard-b]]
