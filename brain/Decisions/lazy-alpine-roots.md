# Lazy Alpine roots on the homepage
Date: 2026-12-05
Status: accepted (built on `feature/mobile-perf`, commit 995f066; not merged)
Related: [[mobile-perf]], [[mobile-pass]], [[mobile-pass-judgment-calls]]

## Context
Phone Lighthouse showed Alpine booting the join form and gallery lightbox on load, while the visitor had not touched them. Main-thread time (TBT) was high, and the hero console was already heavy. The site must never feel slow (mobile-pass performance rule).

## Decision
- Use Alpine's built-in `x-ignore` on the join form scope and the gallery lightbox scope. Alpine skips them until they are woken.
- Code lives in one file: `resources/js/alpine-lazy.js`.
- Wake rules (any one wakes the root):
  1. The root is near the viewport (IntersectionObserver).
  2. Touch, focus or click inside the root.
  3. URL has `#join` or a `?role` param.
- `fbclid` and `utm_*` params do not wake a root. Ad and social links stay light.
- After wake, dispatch `join:open` again, so an Apply tap that happened during wake still opens the sheet.
- After a failed no-JS submit on `/join`, the join form is eager so server errors show with their fields.
- No new package. Uses Alpine's `x-ignore` (already in Alpine 3) and the browser IntersectionObserver API.

## Why this shape
- One place decides wake timing. Blade views only add `x-ignore`; they hold no logic.
- A root that never wakes costs nothing. A root that wakes late loses at most one tap, fixed by re-dispatching `join:open`.
- Tracking params must not wake forms, because social traffic would pay the full cost on every open.

## Consequences
- Code that needs Alpine state inside a lazy root must wait for wake. Do not add `x-init` logic that expects the scope on load.
- Playwright checks must tap or scroll before reading Alpine state.
- Tests stay on the public interface (page HTML and events), not on Alpine internals.

## Rejected
- Removing Alpine from the homepage. Too large a change for the gain; kept as a later idea in [[Backlog]].
- Loading the join form only on click with a separate script. Would duplicate the form logic.
