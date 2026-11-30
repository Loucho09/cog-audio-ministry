# Apply flow owner choices
Status: accepted
Date: 2026-11-30
Related: [[apply-flow-v2]], [[apply-sheet-teleport]], [[join-applications]]

## Owner choices
- (a) Email stays required. Approval creates the account and sends the set-password email.
- (b) Branch picker is in step 2 ("Your church").
- (c) Roles are stored as a JSON column (`join_applications.roles`). Migration is additive. `role` = first pick.
- (d) The modal is used on desktop too (centred, 640px and up). The Join section right column shows "Your path to serve".

## Kept on purpose
- Consent checkbox kept for privacy.

## Brand exceptions (from the owner brief)
- Green success tick (`#22c55e`), scoped to `.join-sheet` only. This is an exception to the no-green rule, limited to the Apply sheet success state.
- Soft black gradient fade replaces the hard caption bars on gallery photo cards. CLAUDE.md says no gradients; the brief asked for soft fades, so this is an owner-approved exception.
- Header bottom border removed.
