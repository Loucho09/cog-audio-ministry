# "Serving" label on member home stays green
Date: 2026-12-17
Status: accepted
Related: [[confirmed-pill-primary]], [[dark-mode-css-variable-tokens]]

## Context
QA report item L (contrast) asked whether `.mh-you-yes` (the "Serving" label on a member's accepted duty row, `resources/css/member-home.css`) should switch to blue to match the brand, or stay green.

## Decision
Keep it green (`--color-ok`). This was the owner's choice on 2026-12-17.

## Why
The green already passes WCAG AA: #15803D is about 5:1 on white in light mode, and #86EFAC is far above 4.5:1 on the navy surface in dark mode. Green reads as "you're on duty" at a glance.

## Consequences
- This is a deliberate exception to [[confirmed-pill-primary]], which keeps the "Confirmed" pill blue. Don't "fix" one to match the other without asking the owner.
