# "Seen by X of Y" from notification reads
Date: 2026-12-03
Status: accepted
Related: [[admin-dashboard-mix]], [[pin-one-per-scope]], [[got-it-uses-notifications]], [[announcements]]

## Context
The admin pinned card should show how many members have seen the pinned announcement. There is no read table for announcements.

## Decision
- "Seen by X of Y": X = `AnnouncementPosted` notifications read, Y = notifications sent for that announcement.
- One grouped query (`AnnouncementPins::seenByMany`) for lists.
- Y = 0 shows "Not sent to members yet".
- All-branches pins count members of every branch.

## Why
Reuses the "Got it" data already in `notifications` ([[got-it-uses-notifications]]). No new table.

## Consequences
- The count depends on notifications existing. Old announcements without them show "Not sent".
- `notifications.data->announcement_id` has no index. Parked in [[Backlog]].

Date: 2026-12-03
Link: [[admin-dashboard-mix]]
