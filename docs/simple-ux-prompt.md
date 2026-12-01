# Feature: "Simple UX for non-tech users" (whole app, in phases)

## Read first, then plan. No code until I approve.

**Read these first:**
- `CLAUDE.md`, `brain/00-Index.md` and `brain/Roadmap.md`.
- The `brain/Features/` specs for:
  - duty roster (`duty-roster.md`), duty swaps (`duty-swaps.md`), duty availability (`duty-availability.md`), duty guest assign (`duty-guest-assign.md`);
  - equipment QR loans, equipment scanner and training records;
  - announcements, join applications and dashboards.

Follow the **"Adding a new feature"** protocol and the **Architecture rules** from CLAUDE.md.

**Goal:** admins and members who are not tech-savvy can do their everyday tasks without help:
- build the roster;
- answer a duty;
- get someone to cover them;
- borrow and return gear;
- read announcements.

This is a big feature. Split it into phases and **propose each phase separately. Wait for my OK before each one.**

---

## Step 0: clean up branches first (before any UI work)

1. List every unmerged feature branch. Expected: `equipment-qr-loans`, `equipment-scanner`, `training-records` and `auth-dashboard-redirect`, plus any others you find. Also confirm whether `homepage-hero-redesign` is fully merged into `main`; I believe it was merged on 2026-11-30.
2. For each branch, tell me:
   - what it changes;
   - whether its tests pass;
   - whether it conflicts with `main`;
   - what it still needs before it can merge.
3. **Do not start the restyle on top of unmerged work.** Wait for me to decide which branches to merge first.

---

## Design principles

Save these in `brain/Decisions/simple-ux-principles.md`.

- **Each screen first answers "What do I need to do?"** One main button per card.
- **Status always shows color + icon + word**, never color alone. This works in light and dark mode and for color-blind users.
- **Plain words, with one glossary used everywhere.** Create `brain/Glossary.md` and put the labels in `lang/en/` files. Keep the enum values and database names; change only what users see.

| Internal | User sees |
|---|---|
| swap | cover ("Ask someone to cover") |
| claim | "I can cover" |
| slot | spot |
| assignment | duty |
| generate events | "Create this month's services" |
| return_condition | "How is it?" |
| approved swap | "Covered" |

- Warm, Tagalog-friendly copy. Short sentences. No jargon, no error codes.
- **Tap targets at least 44px. Everything works at 360px wide.** Form inputs use a 16px font, so iPhones don't zoom in.
- Use the console brand tokens (the same colors and fonts as the homepage).
- **Members and admins do daily tasks on simple Blade pages. Filament is only for rare setup.**
- **Use Undo instead of "Are you sure?"** for small actions: an "Assigned Carlo · Undo" toast for 5 seconds. Keep confirmations only for things that can't be undone.
- **Show dates and times in Asia/Manila time:** "Sat, Dec 6 · 5:30 PM · in 4 days".

---

## Phases, in order (ask me before each one)

### Phase 1: Shared kit
- A generic `<x-status-pill>` with 4 states. Each has a color, an icon and a word: **done**, **waiting**, **needs you**, **info**.
- `<x-action-card>`: a title, details and one main button, with an optional secondary link.
- `<x-step-tracker>`: 2 to 4 steps with done, current and next states.
- `lang/en/` labels for the glossary.
- A hidden `/dev/kit` page, **local environment only** (404 everywhere else), showing every component in light and dark mode so I can check them.

### Phase 2: Member home, "What do I need to do?"
- One list that combines:
  - duties that need a reply;
  - borrowed gear that's due back (overdue first);
  - unread announcements.
- Two shortcut buttons: **"Borrow or return gear"** and **"My schedule"**.
- When everything is done, show a friendly message ("Wala kang kailangang gawin ngayon. Salamat!").
- Put a small read-only interface in front of it, for example `MemberTodo::for(User $user): Collection<TodoItem>`. The items come from the existing services. **Propose the interface first:** the TodoItem fields, the sort order, the sources and the errors.

### Phase 3: Admin home to-do inbox
- Counts, with one button each, for:
  - empty spots this week;
  - people who want to join;
  - cover requests waiting for approval;
  - gear not returned.
- **Branch scoping only goes through the existing central branch scoping.** Never add a new `where('branch_id')` check.
- **Propose the interface first**, for example `AdminTodo::for(User $admin)`.

### Phase 4: Duty flows

Write the spec in `brain/Features/duty-ux-simple.md`; create it if it's missing. Suggested split: **v1 is the member side (4b and 4c)**, and **v2 is the admin week board (4a)**. Use branch `feature/duty-ux-simple`.

**4a. Admin week board.**
- A custom page under Roster, branch-scoped through the existing scoping.
- One screen per week. The columns are that week's services (Tue 7 PM, Wed 7 PM, Sat 5:30 PM and the Sunday ones). The rows inside are the duty spots.
- Each spot shows color + icon + word: **said yes** / **waiting** / **can't make it** / **empty** (a dashed "+").
- **Tapping an empty spot** opens a short member list:
  - available members first;
  - members marked away are crossed out and can't be picked;
  - members already on another duty at the same time are shown with a warning;
  - a "Guest name" option at the end.
  - One tap assigns, with an Undo toast.
- **Banner:** "N spots still empty this week".
- **"Copy last week"** copies people into matching spots, skips anyone marked away, and shows a summary ("Copied 9 · Skipped 2 (away) · 1 spot had no match").
- Previous and next week arrows.
- **It must work on a 360px phone.** On a phone, show one service at a time with swipe or tabs between services.
- If two admins assign the same spot at the same time, the first one wins. The second sees "Someone just filled this spot", and the board refreshes.

**4b. Member duty card** (dashboard and "My schedule").
- One card per duty showing:
  - the date, time, service and role;
  - the "arrive by" time;
  - how many days away it is.
- Two big buttons: **"Yes, I'll serve"** / **"I can't"**.
- **"I can't"** opens:
  - an optional reason (Work, Sick, Travel, Family, Other);
  - two choices: **"Ask someone to cover"** or **"Just decline"**.
  - The branch admin is notified either way. Reuse the Phase 5 notification module.

**4c. Cover request** (the existing swap flow, renamed for users).
- Use the words "Ask someone to cover", "I can cover" and "Covered". **Never use "swap", "claim" or "slot" in member-facing text.** Keep the enum values; change only the labels.
- The member can ask **everyone in the branch** or **one specific person**.
- A **3-step tracker:** Asked → [Name] said yes → Admin OK. Add the line: "You're still on duty until the admin approves."
- If two people tap "I can cover" at the same time, the first wins. The second sees: "Someone already covered this. Salamat pa rin!"
- **The admin approve/reject screen** shows "Ben → Carlo · Sat 5:30 PM Camera" with **"Approve"** / **"Not this time"**.
- **Expired requests** say "No one could cover in time", and the original member is told they're still on duty.

**Rules for Phase 4:**
- **Keep the business logic in `DutyRosterService`, `DutySwapService` and `EventGenerator`.** Before coding, propose any new public methods with their parameters, return values and errors, for example `copyWeek(Branch $branch, CarbonImmutable $weekStart): CopyWeekResult` and a week-board query. **Wait for my approval.**
- **No new tables if you can avoid them. Ask before any schema change.**
- **Fix the spec drift and note it in the brain:**
  - `duty-swaps.md` says branch admins can claim, but `DutySwapService::claim()` blocks them. **Ask me which one is correct.** Don't guess.
  - Remove the leftover branch-head mentions in `duty-roster.md` and `duty-guest-assign.md`.

### Phase 5: Equipment
- Condition as **3 big buttons:** Good / Small problem / Broken. Show an optional note field only for Small problem or Broken.
- When an item isn't available, show the reason in plain words ("Borrowed by Ana until Sun", "Being repaired").
- Clearer scanner labels.
- **A camera help message** when the camera is blocked or missing: how to allow it in Chrome and Safari, plus a "Type the code instead" fallback.

### Phase 6: Admin forms
- Training levels shown as **"Still learning" / "Can do with help" / "Can do alone"**, with one trainer field.
- Announcements with a **live preview** and three choices: **Post now** / **Schedule** / **Save draft**.

### Phase 7: Join and first login
- Clearer labels.
- A helpful duplicate-email message ("This email already has an account. Log in or reset your password").
- A friendly reason on the forced password change page ("For your safety, please set your own password before you start").

---

## How to work, for every phase

1. **Plan first:**
   - a mini spec in `brain/Features/`;
   - slices of about 5 files or fewer in `brain/Tasks/`;
   - a 3 to 5 bullet plan.
   - **Then wait for my OK.**
2. **Build one slice at a time** on its own `feature/` branch.
3. **Tests for each slice:**
   - the happy path;
   - an authorization failure, especially **branch scoping on the admin inbox and the week board** (an admin from branch A must never see or change branch B);
   - for UI slices, a 360px and a desktop browser check in light and dark mode.
4. Run **Pint**, then the **reviewer agent**, then commit.
5. **Update the brain** at the end of each phase: the spec, the decisions, the glossary and the roadmap.
6. **Don't push if anything fails. Tell me what failed even in other features, not only this one.** Don't merge into `main` without my OK.
