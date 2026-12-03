# Pin visibility
Date: 2026-12-03
Status: accepted
Related: [[member-dashboard-b]], [[announcements]], [[pin-one-per-scope]]

## Context
Members and admins need to see the right pins, and only the super-admin should manage all-branches posts.

## Decision
- The all-branches pin is shown first, then the member's own branch pin.
- Members and branch admins of that branch see the pins for their branch.
- The super-admin sees the all-branches pin and every branch's pin on the admin overview.
- Members cannot close pins.
- Branch-admins never touch all-branches rows.

## Why
Church-wide news goes first. Branch pins stay with their branch. Only the super-admin owns all-branches content.

## Consequences
- Visibility is checked in `AnnouncementPolicy` and `AnnouncementPins::pinnedFor`, never in Blade.

Date: 2026-12-03
Link: [[member-dashboard-b]]
