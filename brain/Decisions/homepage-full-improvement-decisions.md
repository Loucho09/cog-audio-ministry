# Homepage full improvement: decisions
Date: 2026-11-29
Status: decided (owner brief "HOMEPAGE — FULL IMPROVEMENT"; owner said "don't stop to ask")

Related: [[homepage-full-improvement]], [[hero-css-console]], [[join-applications]]

## 1. 3D desk stays off
- The brief allows keeping the CSS console if the 3D desk cannot match it.
- The CSS console is the only hero visual. The 3D PBR items are not built.
- Revisit later: [[Backlog]].

## 2. Branch options in the join form
- Options come from the `branches` table (Dasma, Trece, Silang, Jabez).
- Dasma reads "Dasma · Marilag" via `ministry.join_branch_labels`. Marilag is a subdivision, not a fifth branch ([[marilag-is-dasma-subdivision]]).

## 3. "Admin / Audio Head" recipients
- Join notifications go to the chosen branch's branch-admins and all super-admins (mail + database).
- One separate mail goes to `ministry.email`, in its own try/catch so a failure does not block the others.
- The branch-head role no longer exists ([[remove-branch-head-decision]]).

## 4. Role, experience and availability return to the join form
- The owner brief brings back `role`, `experience` and availability (as `available_services`), plus an optional `message`.
- This overrides [[join-form-fields-trimmed]] in part. That note is kept as history; the rest of its decision (short form, consent, Facebook link optional) still stands.
- New nullable columns: `role`, `experience`, `available_services` (json), `message`. `age` is now nullable ([[join-application-rules]] still holds: no age minimum).

## 5. Hero console colour exception
- Scoped to the hero console only (see [[hero-join-brand-exception]]).
- Blue meters, red peak. Red only for LIVE, MUTE and the desk light.
- LIVE red is allowed wherever a live state shows (hero and schedule LIVE card).
- No green. The homepage accent rule (no red on the homepage) still applies to the rest of the page.
- The same exception should be copied into `CLAUDE.md` by the owner (the file sits outside `brain/`, so it was not edited here).

## 6. Static analysis
- No lint or static-analysis tool exists in the project. Checks are Pint (`--test`), the Pest suite and `npm run build`.
- No package added.

## 7. Lighthouse measured both ways
- `artisan serve` (no gzip): median 73 (73/52/74). This is the dev-server view.
- Gzip static snapshot (production-like): 85/85/88, accessibility 100, CLS 0.
- Owner decides whether the dev-server number blocks the push. Follow-ups in [[Backlog]].
