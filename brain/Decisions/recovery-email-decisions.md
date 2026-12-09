# Recovery email decisions

Date: 2026-12-09. Owner-approved. Feature: [[recovery-email]].

## Owner-approved choices
- `must_change_password` stays default `false`. It is true only for temporary passwords and the CLI super-admin.
- No 2FA now. Admins for `/admin` need a verified recovery email instead. 2FA for admins is in [[Backlog]].
- Security events use a `security_events` table, not an activity-log package (no new package).
- Admin security UI is a Security section on the Blade `/settings` page. No Filament profile page.
- Setup step 2 asks for the current password, unless the password was just set in step 1 (15 minutes, same session).
- Forgot password over the limit returns the same generic message as normal ("If that email is registered..."). No 429, nothing leaked.

## Accepted risks
- Taken-address enumeration: a logged-in user sees "already used by another account" for an address that exists. Accepted because accounts are invite-only, the user is signed in, and routes are throttled.
- Old verify link reuse: after a clear, if the same address is requested again, a still-valid older link works. Accepted because only the mailbox owner holds the link.

## Related
- Feature spec: [[recovery-email]]
- Follow-ups: [[Backlog]] (section "Recovery email follow-ups")
