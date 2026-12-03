# "Got it" uses existing notifications
Date: 2026-12-03
Status: accepted
Related: [[member-dashboard-b]], [[announcements]], [[duty-notifications]]

## Context
Members need a "Got it" button on Other announcements. There is no per-user read table for announcements, and the owner asked for no new table.

## Decision
- "Got it" marks the member's unread `AnnouncementPosted` notification read (`notifications.read` route).
- The button shows only when that unread notification exists.
- The same button appears on the pinned card. The pin itself stays, so the bell can clear.

## Why
The bell already tracks unread items. Reusing it avoids a new table and keeps one source of truth.

## Consequences
- No read receipts per announcement. Only the member's own notification is marked.
- A pin stays visible after "Got it".

Date: 2026-12-03
Link: [[member-dashboard-b]]
