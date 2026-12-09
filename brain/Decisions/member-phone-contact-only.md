# Member phone is contact only (2026-12-09)

Status: decided
Related: [[member-phone]], [[recovery-email]], [[recovery-email-decisions]]

## Decision
- The optional contact phone number is for the branch admin to reach a member about duties. Nothing else.
- No SMS, no OTP, no sign-in or recovery use, no new packages.

## Why
- SMS costs money per message. It needs a provider, a new Composer package and spending limits in `SPENDING-LIMITS.md`. None of that is wanted for v1.
- A phone number that is not verified is fine for contact, but not for security. Recovery stays on email.

## Superseded duplicate build
- A second recovery-email build existed on branch `feature/recovery-contacts`. It was set aside in a git stash named `superseded: recovery-contacts duplicate build (2026-12-09)`.
- Reason: `feature/recovery-email` was already built and more complete.
- Owner choice: keep the earlier build and add the phone on top ("keep earlier + add phone").
- The stash is kept, not deleted.
