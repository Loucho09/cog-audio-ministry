# Prompt 1 of 2: Member dashboard redesign (Design B "Simple big cards")

Run this FIRST. When it is merged, run `docs/admin-dashboard-prompt.md` (prompt 2).

Paste everything below the line into Claude Code.

---

Read `CLAUDE.md`, then `brain/00-Index.md`, `brain/Roadmap.md`, and only these notes: `brain/Features/dashboards.md`, `brain/Features/simple-ux-member-home.md`, `brain/Features/announcements.md`, `brain/Features/simple-ux-gaps.md`, `brain/Reports/overnight-2026-12-02.md`.

Follow the "Adding a new feature" protocol and the "Architecture & Module Design" rules in CLAUDE.md (propose the interface first, then wait for my OK). One slice at a time.

## Step 0: get back to dev mode (before anything else)
1. Run `composer install`, then `php artisan optimize:clear` (the folder is still in "production rehearsal" mode, so tests and pint don't run).
2. Run `git status` and `git branch --no-merged main`. If `feature/simple-ux-gaps` is still not merged, STOP and tell me. I'll check it in the browser and merge it first. Don't build on top of it.
3. When main is clean: create branch `feature/member-dashboard-b` from `main`.

## Goal
Redesign the member dashboard (`/dashboard`, `member` role only) to Design B: simple big cards, Tagalog-friendly, easy for non-techy members. It must fit phone, tablet and PC. Admin screens stay as they are.

Design reference (look only, NOT code to copy): `docs/design/member-dashboard-b/phone.dc.html`, `tablet.dc.html`, `desktop.dc.html`. They are mockups from a design tool: read their inline styles for layout, order, sizes and spacing, then rebuild in Blade + Tailwind theme tokens + Alpine. Hex colors in the mockups map to our tokens (`background`, `surface`, `text`, `primary`, `signal`, `console`). Text in [brackets] = real data from the database. Numbers like "2" are sample data.

## Layout by screen size

**Phone (< `md`, check at 360px):**
1. Top: avatar circle with first initial, "Hi," + member name, bell with red unread dot (existing notifications).
2. Pinned announcement card (light blue, "PINNED · FROM YOUR ADMIN", date, title, short text, "Read more"). Hidden if nothing is pinned.
3. "What to do now" blue card: "May N kang gagawin ngayon", the first item from `MemberTodo` as the title, service · time · branch · role, big buttons "Yes, I'll serve" / "I can't" (reuse existing duty-card actions), and a small mono line "1 OF N · NEXT: ...". When nothing to do: "Wala kang kailangang gawin ngayon. Salamat!"
4. "This week" list: date block (day + number), service name, time · role, status pill ("Looking for cover", "Confirmed", "Waiting", "Covered"), and "See all".
5. "Gear with you": borrowed items with a Return button. Hidden if none.
6. "Other announcements" (not pinned) with "Got it".
7. Fixed bottom menu: Home, Schedule, round dark "Scan gear" QR button in the center (raised), Covers, Me. Add bottom padding so the menu never covers content.

**Tablet (`md` to `lg`):** slim left icon rail (Home, Schedule, Covers, Me, round Scan button at the bottom) instead of the bottom menu. Pinned card full width (Read more on the right). Blue to-do card with the 2 buttons stacked on the right. Then 2 columns: This week | Gear with you + Other announcements.

**PC (`lg` and up):** full left sidebar with words: Home, My schedule, Covers, Days I can't serve, My training, My profile, plus a dark "Scan gear" button. Header: "Hi, [Name]" + big heading "May N kang gagawin ngayon", bell and avatar on the right. Pinned card full width. 2 columns: left (wider) = blue to-do card + This week; right = Gear with you + Other announcements. Content max width about 1120px, centered.

No sideways scrolling at any width. Light and dark mode both work (dark = navy tokens).

## New: pinned announcement (seen by everyone it is meant for)
- Who sees a pinned announcement:
  - Pinned by a **branch-admin**: every **member AND every admin** of that branch (member dashboard top card + admin overview "Pinned" card).
  - Pinned by the **super-admin** as "All branches": every member and every admin in **all branches**.
- Only ONE pinned per branch (pinning a new one unpins the old) plus at most ONE "all branches" pin. If both exist, show the all-branches pin first, then the branch pin.
- Members cannot close it; it stays until an admin unpins it.
- Data: add `is_pinned` (boolean, default false) and `pinned_at` (nullable timestamp) to `announcements`. Use the existing nullable `branch_id` (or the existing "all branches" rule, if announcements already have one) for the all-branches case. Schema change: show me the migration plan first.
- Filament: "Pin to top" toggle in the announcement form, a "Pinned" badge in the list. Only the super-admin sees the "All branches" option. Branch scoping through the existing policies/scopes, never in the view.

## Role checks (every role must work)
Write Pest tests through the module's public interface for EACH role:
- **member**: sees own branch pin + all-branches pin; never another branch's pin; cannot pin/unpin (403); dashboard shows the pinned card only when one exists.
- **branch-admin**: can pin/unpin only in own branch (403 for another branch); cannot create an all-branches pin; sees the pin on the admin overview.
- **super-admin**: can pin for any branch or all branches; sees everything.
- **guest (not logged in)**: redirected to login; never sees pins.
- Pinning a new one unpins the previous one in the same scope.

## Rules
- Reuse existing logic: `MemberTodo`, `DutySwapService::coverableBy`, notifications, equipment loans, announcements. No business logic in Blade or controllers.
- Keep the glossary words: "Yes, I'll serve", "I can't", "I can cover", "Looking for cover", "Covered", "your admin".
- Theme tokens only (no hardcoded hex), `rounded-console`, `font-sans` / `font-mono`, 44px minimum tap targets, real `<button>` / `<a>`.
- "Confirmed" pill: the mockup uses green. Ask me: keep green (member area only) or use `primary`.
- No new packages.

## How to work
1. Restate the task in 2-3 sentences and ask at most 3 questions.
2. Write `brain/Features/member-dashboard-b.md` (spec template) and `brain/Tasks/member-dashboard-b-tasks.md`. Propose the pinned-announcement interface (methods, params, returns, errors). Wait for my OK.
3. Build in slices (each about 5 files or fewer, commit after each):
   - S1: pinned announcement migration + model/module method + tests
   - S2: Filament "Pin to top" toggle + Pinned badge + tests
   - S3: phone layout (all sections + bottom menu + empty states)
   - S4: tablet rail + PC sidebar layouts
   - S5: polish: dark mode, 360px check, a11y, loading states
4. After each slice: `php artisan test`, `./vendor/bin/pint`, `npm run build`. Fix failures first.
5. At the end: run `reviewer`, fix must-fix items, then `brain-keeper` updates the brain (spec status, Roadmap, decisions).
6. Do NOT push or merge. Tell me how to check it in the browser (demo account member1@cogdasma.audio, admin@cogdasma.audio).

## Final result I will check
- `/dashboard` as a member on phone (360px), tablet (768px) and PC (1280px+) matches the 3 mockups' layout.
- A branch-admin pins an announcement: every member and admin of that branch sees it; other branches don't. Super-admin "All branches" pin shows to everyone. Pinning another replaces it; unpinning removes it.
- Role tests pass for member, branch-admin, super-admin and guest.
- The "Yes, I'll serve" / "I can't" buttons, "I can cover", Return gear and "Got it" all still work.
- Empty states show when there is no duty, gear or announcement.
- All tests pass, pint clean, build OK, brain updated, branch `feature/member-dashboard-b` ready for me to merge.
