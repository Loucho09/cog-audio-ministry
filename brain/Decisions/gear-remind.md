# Gear return reminder (one per 24h, queued)
Date: 2026-12-03
Status: accepted
Related: [[admin-dashboard-mix]], [[equipment-qr-loans]], [[Backlog]]

## Context
Admins see overdue gear on the home but had no way to nudge the borrower. No gear reminder notification existed.

## Decision
- New `GearReturnReminder` notification (queued, database + mail).
- Only overdue open loans can be reminded.
- At most once per 24h per loan. The cache lock is taken before send and released if the send fails.
- The email links to the dashboard, never to the QR token URL.
- Production needs a shared cache driver (atomic locks).

## Why
A reminder is the admin's one button for overdue gear. The lock stops double emails from double clicks. The QR token is a loan credential, so it stays out of email.

## Consequences
- `EquipmentLoanService::remind(User $admin, EquipmentLoan $loan): bool` is the single entry point.
- Production `CACHE_STORE` must support locks. Add to the production checklist ([[Roadmap]]).

Date: 2026-12-03
Link: [[admin-dashboard-mix]]
