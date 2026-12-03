# Prompt 2 of 2: Admin dashboard redesign (A + B + C combined)

Run this AFTER prompt 1 (`docs/member-dashboard-b-prompt.md`) is finished and merged, because it uses the pinned announcement built there.

Paste everything below the line into Claude Code.

---

Read `CLAUDE.md`, then `brain/00-Index.md`, `brain/Roadmap.md`, and only these notes: `brain/Features/admin-dashboard.md`, `brain/Features/simple-ux-admin-inbox.md`, `brain/Features/duty-ux-simple.md`, `brain/Features/simple-ux-gaps.md`, `brain/Features/member-dashboard-b.md`, `brain/Features/reports.md`.

Follow the "Adding a new feature" protocol and the "Architecture & Module Design" rules in CLAUDE.md (propose the interface first, then wait for my OK). One slice at a time.

## Step 0
1. Check that `feature/member-dashboard-b` is merged into `main`. If not, STOP and tell me.
2. `git status` clean, then create branch `feature/admin-dashboard-mix` from `main`.

## Goal
Redesign the admin home (the page an admin lands on after login) so a branch-admin or the super-admin sees everything that needs them in one place, on phone, tablet and PC. It mixes 3 designs:
- **From C (console):** 4 number boxes "CH 01 Applications / CH 02 Empty spots / CH 03 Covers / CH 04 Gear out", a "Services this week" list with fill bars (filled / empty / looking for cover), and "Recent activity".
- **From A (inbox):** a "To do" list, one row per thing to act on, each with its button: Review (application), Approve (cover), Open board / Fill (empty spots), Remind (gear not returned). Heading "N things need you today".
- **From B (week board):** the existing week board stays its own page ("Week board" / "Board" in the menu); this task only makes it fit phones (one service at a time) and links to it from the home.
- **Pinned announcement card** (from prompt 1): shows the current pin for this admin's branch (and the all-branches pin), with "Seen by X of Y", Edit and Unpin.

Design reference (look only, NOT code to copy): `docs/design/admin-dashboard/desktop.dc.html`, `tablet.dc.html`, `phone.dc.html`, `week-board-desktop.dc.html`, `week-board-phone.dc.html`. They are design-tool mockups: read inline styles for layout, order and sizes, then rebuild with our stack and theme tokens. [Brackets] = real data. Numbers are sample data.

First, look at how the admin home works today (Filament dashboard + `AdminTodo` inbox + week board route) and propose WHERE the new home lives: a custom Filament dashboard page with our own Blade view, or a Blade page outside Filament. Keep Filament resources (the list/edit screens) as they are. Ask me before choosing.

## Layout by screen size
**PC (`lg`+):** left sidebar with words: Overview (badge with to-do count), Week board, Members, Join applications (count), Announcements, Gear, Training, Reports, and "View homepage as visitor" at the bottom. Header: "Good morning, [Admin name] · week dates", h1 "N things need you today", buttons "Add event" and "New announcement". Then: pinned card (full width), 4 number boxes in a row, then 2 columns: To do (wider) | Services this week + Recent activity. Max width about 1160px.

**Tablet (`md` to `lg`):** slim left icon rail (Overview, Board, Members, News, More). Same order; number boxes in one row of 4; To do full width; then 2 columns: Services this week | Recent activity.

**Phone (< `md`, check 360px):** "ADMIN · [BRANCH]" label + "Hi, [Admin name]" + bell. h1, pinned card (Edit / Unpin full width), number boxes 2x2, To do (pill on top, text + button below), Services this week, Recent activity. Fixed bottom menu: Overview, Board, round blue "+" (New announcement) in the center, Members, More ("More" opens the other pages).

**Week board on phone:** week arrows + "3 EMPTY · 1 COVER" label, a row of service buttons (one service at a time, selected = primary), the service card with each role and either the member or a dashed "+ Assign", a member picker (search + "Free that day" list, trained members marked), and a sticky bar with "Copy last week" / "Send to members" above the bottom menu. Reuse the existing week board logic (`CopyWeekResult`, Undo toast, send to members). Desktop week board stays a table like `week-board-desktop.dc.html`.

No sideways scrolling anywhere. Light and dark mode both work.

## Data and logic
- Reuse existing modules: `AdminTodo`, the week board / roster services, `DutySwapService`, join applications, equipment loans, announcements (with the pin from prompt 1), notifications.
- Number boxes, "Services this week" fill bars and "Recent activity" need read-only queries. Put them behind ONE small interface (for example an `AdminOverview` module with methods like `counts(User $admin)`, `servicesThisWeek(User $admin)`, `recentActivity(User $admin, int $limit)`). Propose the exact interface first.
- "Recent activity": if there is no activity log table, build it from existing timestamps (duty responses, swaps, applications, loans). Do NOT add a new table without asking me.
- "Seen by X of Y" for the pinned announcement: use the notifications read state if it exists; otherwise ask me before adding anything.
- "Remind" for gear sends the existing notification type, or ask me if none exists.
- No new packages. Theme tokens only, `rounded-console`, `font-mono` for labels and numbers, 44px tap targets.

## Role checks (every role must work)
Pest tests through the public interface, for EACH role:
- **branch-admin**: sees only their own branch's counts, to-dos, services, activity and pin; another branch's data never appears; cannot open another branch's board (403).
- **super-admin**: sees all branches, with a branch switcher (or "All branches"); counts add up correctly.
- **member**: cannot reach the admin home or `/admin` (403 or redirect to `/dashboard`).
- **guest**: redirected to login.
- After login, admins land on the new admin home and members on `/dashboard` (keep the existing redirect rule).

## How to work
1. Restate the task in 2-3 sentences and ask at most 3 questions (include where the home lives).
2. Write `brain/Features/admin-dashboard-mix.md` and `brain/Tasks/admin-dashboard-mix-tasks.md`, and propose the `AdminOverview` interface. Wait for my OK.
3. Slices (each about 5 files or fewer, commit after each):
   - S1: `AdminOverview` module (counts, services this week, recent activity) + role tests
   - S2: PC layout (sidebar, header, pinned card, number boxes, To do, services, activity)
   - S3: tablet rail + phone layout with bottom menu
   - S4: week board phone view (one service at a time, picker, sticky bar)
   - S5: polish: dark mode, 360px check, a11y, empty states ("Wala kang kailangang gawin ngayon. Salamat!" when the to-do list is empty)
4. After each slice: `php artisan test`, `./vendor/bin/pint`, `npm run build`. Fix failures first.
5. At the end: `reviewer`, fix must-fix items, `brain-keeper` updates the brain.
6. Do NOT push or merge. Tell me how to check it (admin@cogdasma.audio, a second-branch admin, member1@cogdasma.audio).

## Final result I will check
- As a COG Dasma branch-admin on PC, tablet and phone: the home matches the mockups; the numbers, to-dos, services and activity are only for COG Dasma; every To do button works.
- As the super-admin: can see all branches and switch between them.
- As an admin of another branch: sees none of COG Dasma's data.
- As a member: cannot open the admin home.
- Week board on a phone: one service at a time, assign works, Copy last week and Send to members work.
- Pinned card shows Seen by X of Y, and Edit / Unpin work.
- All tests pass, pint clean, build OK, brain updated, branch `feature/admin-dashboard-mix` ready for me to merge.
