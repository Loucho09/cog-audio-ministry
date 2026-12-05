# Apply flow v2
Status: done, merged to local main via `homepage-hero-redesign` (not pushed; origin/main is 10 commits behind); owner brief `docs/hero/apply-flow-fix-prompt.md`, mockups `docs/hero/apply-*.png`)
Phase: 3 follow-up (homepage)
Goal: a clear, short apply flow for the homepage Join section, usable on phones, tablets and desktop. Replaces the inline join form on the homepage with a 3-step Apply sheet and a success screen.
Users: visitor
Screens / routes:
- Homepage Join section (CH 06): "Apply" opens the Apply sheet. Right column on desktop shows "Your path to serve".
- Phone (below 640px): bottom sheet, 93dvh, drag handle.
- 640px and up (desktop too): centred modal.
- Step 1: roles, multi-select cards.
- Step 2: contact fields and "Your church" (branch picker).
- Step 3: availability chips from real services, plus "Special events", experience, note, consent.
- Success screen: "Salamat, {first}!" with the success list (brief text).
- `/join` page keeps the inline form (same fields, same server rules).

Behaviour:
- Overlay z 90 (`join-overlay`), sheet z 100 (`join-sheet`).
- Scroll lock with restored scroll position; page made `inert` while open; focus trap.
- Closes on Esc, the x button, overlay click, swipe down (phone), and browser back.
- If the form has answers, closing asks "Leave? Your answers are saved."
- Draft saved in localStorage key `cog-join-draft`, 7-day expiry. Consent is never restored. Honeypot is never stored. Draft is cleared on success.
- Phone number: +63 prefix, auto-format while typing. Server normalises to +639XXXXXXXXX.
- Experience labels: Brand new / Some experience / I have served before.
- Message max 500 characters. Full name max 80 characters and must contain first and last name.
- Honeypot: the JSON reply has the same shape as a real success, so bots get no signal.
- Rate limit unchanged (5/min).

Data changes:
- Migration `2026_11_30_100000_add_roles_and_special_events_to_join_applications_table` (additive, no data loss).
- `join_applications.roles` (JSON), backfilled from the old `role` column.
- `join_applications.special_events` (bool).
- `role` stays and holds the first pick, so existing admin screens and emails keep working.
- `JoinApplication::roleLabel()` is still used until the Backlog cleanup item is done.

Permissions:
- Public form, no login.
- Branch admins and super-admin get the existing queued email (unchanged recipients).
- Approval flow unchanged: approving still creates the account and sends the set-password email. Email stays required.

Out of scope:
- Server-side draft storage or draft sync across devices.
- Changes to the approval flow or the admin review screens.
- Making email optional.
- Removing the consent checkbox (kept for privacy).

QA:
- `tests/e2e/join_modal.py` rewritten (Python Playwright, see [[e2e-python-playwright]]).
- 6 viewports (360x640, 390x844, 430x932, 768x1024, 1024x768, 1440x900) x light and dark.
- About 388 checks: layout, overlay above header and next section, scroll lock, Esc/x/overlay/back/swipe close with scroll restore, chip preselect, draft restore, blur validation messages, keyboard simulation, submit and success, no console errors.
- The script waits out the 5/min join rate limit.
- Feature tests: `HomepageJoinFormTest`, `JoinFormTest`, `JoinNotificationTest`, `JoinApplicationDataTest`, `HomepageServicesGalleryTest` updated.

Tasks: none (no separate task file; open items are in [[Backlog]])
Notes / decisions:
- [[apply-sheet-teleport]]: why the sheet is teleported to `<body>`
- [[apply-flow-owner-choices-2026-11-30]]: owner choices and brand exceptions
- [[join-applications]]: parent spec (Phase 3)
- [[join-application-rules]]: no rejection email, duplicates blocked
- [[join-modal-fix-and-audit]]: previous fix that this replaces on phones and tablets
- [[homepage-full-improvement]]: homepage join form background
- [[e2e-python-playwright]]: browser test tooling
