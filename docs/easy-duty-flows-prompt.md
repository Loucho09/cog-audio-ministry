# Feature: "Easy duty flows": plan the month, answer a duty, get a cover, and admin daily work

This builds on the Simple UX work (`docs/simple-ux-prompt.md`, Phase 4) and on whatever the overnight run finished.

**Before you do anything else:**
- read `brain/Reports/overnight-2026-12-02.md`;
- read `CLAUDE.md`, `brain/00-Index.md` and `brain/Roadmap.md`;
- read the specs `duty-roster.md`, `duty-swaps.md`, `duty-availability.md`, `duty-guest-assign.md` and `duty-ux-simple.md`, plus the notification module spec;
- follow the **"Adding a new feature"** protocol and the **Architecture rules**.

**Don't write code until I approve the plan.**

**The goal:** our admins and members are not tech people. Each flow must be doable **in 3 taps or fewer, with no training and no login hunting.** A refined mockup was approved:
- the admin fills a week in 3 steps (Start → Check → Send);
- a member answers from a one-tap text link;
- a member who can't serve picks from people who are free and trained, and the first yes wins.

Use the glossary everywhere: cover, "I can cover", spot, duty. Never "swap", "claim" or "slot" in user-facing text. Keep the enum values and database names.

---

## Flow 1: Build the roster (admin), "Start → Check → Send"

**Step 1, Start.** When a week has empty spots, the admin sees three big choices:
- **"Fill it for me"** (recommended);
- **"Copy last week"**;
- **"I'll do it myself"** (opens the existing week board).

**"Fill it for me" suggests one person per empty spot.** The rules, in order:
1. Never pick someone marked away (availability).
2. Never pick someone who already has a duty at the same time.
3. Prefer people trained for the role. **Training records may still be on an unmerged branch.** If training data isn't on `main`, skip this rule, show "Training check not available yet", and note it.
4. Prefer people with the **fewest duties this month** (fair rotation), then whoever served this role least recently.
5. If nobody fits, leave the spot empty and say why ("No one free who knows camera").

**Step 2, Check.**
- A list grouped by service. Each spot shows the suggested name and **a plain reason**: "Same as last week", "Next in rotation", "Juan is away · Carlo is free", "Only 1 duty this month".
- Tapping a name opens the same member picker as the week board (available first, away crossed out, a busy warning, "Guest name").
- **Nothing is saved or sent until step 3.** Keep the draft in the session or the page state, not the database.
- A checklist at the bottom:
  - ✓ nobody double-booked;
  - ✓ nobody away;
  - ✓ everyone trained (when available).

**Step 3, Send.**
- "Send to everyone?" shows the number of people and duties, plus an example of the message.
- Two buttons: **"Send now"** and **"Save, send later"**. "Save" creates the duties without notifying anyone.
- After sending, a results card shows "2 said yes · 5 waiting · 0 can't". It updates as people answer.

**Reminders:**
- If someone hasn't answered after **48 hours**, send **one** gentle reminder.
- If there's still no answer **24 hours later**, put it in the admin to-do inbox as "No answer from Juan".
- Every member also gets a reminder the day before the duty.

**Service methods** (propose them first, with parameters, return values and errors):
- `DutyRosterService::suggestWeek(Branch $branch, CarbonImmutable $weekStart): WeekSuggestion`. This is **read-only**: it returns spots, suggested users and reason codes. Reasons are codes, and the labels live in `lang/`.
- `DutyRosterService::applyWeek(Branch $branch, WeekSuggestion|array $picks, bool $notify): ApplyResult`. It runs in a transaction, re-checks every rule at save time (data may have changed), and skips and reports conflicts instead of failing the whole week.
- Reuse `copyWeek()` from the overnight work if it exists.

---

## Flow 2: Answer a duty (member), "One tap from the text"

**The message** goes through the existing Phase 5 notification module. It's short and warm:
> Hi Juan! You're on **Camera** this **Sat, Dec 13 · 5:30 PM**. Please arrive by 4:45 PM. Can you serve? [Tap to answer]

**Channels:**
- in-app and email now;
- **Viber and SMS only if a channel already exists.** If not, design the notification so a Viber/SMS channel can be plugged in later, and **ask me before adding any provider or package**.

**The one-tap answer page (no login needed):**
- **The link:** a Laravel **temporary signed URL** for that one duty and that one member. It expires after **7 days** or when the service starts, whichever comes first.
- **What it shows:** a big date, the role, the service time, the arrive-by time and who else is serving.
- **Two huge buttons:**
  - **"✓ Yes, I'll serve"**;
  - **"I can't"**, which continues into Flow 3.
- **Security:**
  - The page shows **only** that duty. No other member data, no navigation into the app.
  - Rate-limit it.
  - A tampered, expired or used-by-someone-else link shows a friendly page: "This link has expired. Log in to answer", with a login button.
  - Answering is idempotent. Tapping Yes twice is fine.
  - The member can change their answer until 24 hours before the service. After that: "Please message your admin."
- **After Yes:**
  - "Salamat, Juan! See you Saturday at 4:45 PM."
  - an **"Add to my calendar"** button that downloads an `.ics` file (no external service);
  - an "Oops, I can't anymore" link.
- **The logged-in duty card** on the member home uses the same two buttons and the same logic. **Keep one code path in the service**, not two.

---

## Flow 3: Get a cover (member), "Pick who, first yes wins"

**Start:** "I can't" opens:
- an optional reason (Work, Sick, Travel, Family, Other);
- two choices:
  - **"Find someone to cover"** (recommended);
  - **"Just tell the admin"** (declines and notifies the admin).

**"Who can cover?":**
- Show up to **5 suggested people**: free that night, not away, trained for the role, fewest duties this month first.
- Each person shows a plain reason line: "Free · Can do alone · 1 duty this month".
- The member taps one or more people, then **"Ask Carlo"** / **"Ask all 3"**.
- **"Ask everyone in the branch"** is a secondary link.

**The person asked:**
- gets a one-tap signed link: "Juan can't make it to Camera · Sat 5:30 PM. You're free that night. Can you cover?";
- answers with **"✓ Yes, I can cover"** / **"Sorry, I can't"**.

**First yes wins:**
- Use a DB transaction plus a row lock, or an atomic update, in `DutySwapService`.
- Everyone else who taps later sees: "Someone already covered this. Salamat pa rin!"
- Their pending asks are closed automatically.

**The tracker** (member side):
- **Asked → Carlo said yes → Admin OK**;
- the line "You're still on duty until the admin approves."

**The admin:**
- one-tap **Approve / Not this time** from the to-do inbox, and from a signed link in their notification;
- the card reads "Juan → Carlo · Sat 5:30 PM Camera", plus "Carlo is free, no other duty that night".

**Optional, ask me first:** a per-branch setting, **"Auto-approve when the person covering is trained for the role"**, which skips the admin step. This probably needs a column or a settings row, so **propose the schema and wait for my yes.**

**Expiry:**
- If nobody says yes by **24 hours before the service**, the request expires.
- The member gets "No one could cover in time. You're still on duty, or message your admin."
- The admin gets it in the inbox.

**Service methods** (propose them first):
- `DutySwapService::suggestCovers(DutyAssignment $duty, int $limit = 5): Collection`
- `DutySwapService::ask(DutyAssignment $duty, array|string $who): CoverRequest` (`$who` is a list of user ids, or `'branch'`)
- `DutySwapService::acceptCover(CoverRequest $req, User $user): CoverResult` (first-yes-wins, typed errors)
- Reuse the existing approve/reject and expiry logic, and add only what's missing.

**The spec drift** about branch admins covering duties: if the overnight run didn't resolve it, **ask me.**

---

## Flow 4: Admin daily work, "Everything in 2 taps from Home"

Admins are volunteers too. The admin side must be as simple as the member side. **Daily admin work happens on simple Blade pages, not Filament.** Filament stays for rare setup only: branches, roles, services and "Create this month's services".

**4a. Admin Home, "Needs you"**
- **A greeting**, plus one line: "4 things need you. Most urgent first."
- **A "This week" card:**
  - a progress ring showing filled spots out of total spots (with an `aria-label`, e.g. "9 of 12 spots filled");
  - the text "3 spots empty";
  - two buttons: **"Fill empty spots"** and **"Next week"**.
- **A "Needs you" list, sorted by urgency.**
  - Each row has: an icon in a tinted tile, a plain title, a small detail line, and **one button that does the action**.
  - The order, most urgent first:
    1. empty spots in the next 7 days (**Pick**), sooner first;
    2. cover requests waiting for approval (**Review**);
    3. people who haven't answered for 2+ days (**See**);
    4. people who want to join (**See**);
    5. gear that's late (**See**). Only if equipment is merged; otherwise skip this item and note it.
- **An "All good" section** lists what's fine ("All gear is back"), so admins feel done, not lost.
- **An empty state** when nothing needs them: "You're all caught up. Salamat, Ate Grace!" with a "Plan next week" button.
- **A bottom navigation** with 4 items, each an icon + label: **Home, Roster, People, More**. Show a count badge only on Home and People, with an accessible label ("Home, 4 need you").
- **A "View site as visitor" eye button** in the app bar, reusing the preview mode from the login-redirect work if it's merged.

**4b. Week board (simplified)**
- Week arrows with "Dec 2 – Dec 8 · This week".
- **Service tabs as big chips**, each showing the time and its own status ("2 empty" with an alert icon, or "Full" with a check).
- One list of spots for the selected service. Each row has the role label, an avatar, the name and a status pill. Empty spots are dashed rows with a **Pick** button.
- **Sticky bottom bar:** **Copy last week** (secondary) and **Fill empty** (primary, which uses `suggestWeek` for the empty spots only, then the Check step).

**4c. Member picker (bottom sheet)**
- Title "Who's on camera?", plus the service and time.
- A search field (16px).
- **Groups:**
  - **Best fit** (star icon; uses the `suggestCovers`/`suggestWeek` ranking);
  - **Available**: people already on another duty at the same time show an amber warning with the reason;
  - **Not available**: away people are struck through and disabled, with the reason ("Away until Dec 10");
  - **"Add a guest name"** at the end.
- **One tap assigns.** Toast: "Carlo is on camera. We'll text them." with **Undo**.
- The sheet is a real dialog: `role="dialog"`, `aria-modal`, focus trap, Esc and overlay-tap to close, and focus returns to the Pick button.

**4d. Approve a cover**
- Big "Juan → Carlo" visual: two avatars with an arrow. Under each name: "Can't make it · Travel" and "Said yes 8:14 PM".
- **Automatic checks, shown as a list:**
  - ✓ Carlo is free that night;
  - ✓ Carlo can do camera alone;
  - ✓ no other duty at that time;
  - ✓ Carlo has 1 duty this month.
  - **A check that fails shows an amber warning with the reason, but the admin can still approve.**
- **Sticky bar:** **Not this time** / **Approve**. Then a result screen and a toast with Undo for 5 seconds. The notification goes out only after the Undo window closes.
- "Both will get a text when you decide."

**4e. No answer yet**
- The people who haven't answered 2+ days after being asked. Each card shows the role, the service, "Asked 3 days ago · reminded once", and a status pill.
- **Three buttons per person:**
  - **Remind** sends one reminder; it's disabled after sending, then shows "Reminder sent just now";
  - **Call** is a `tel:` link to the member's mobile number;
  - **Replace** opens the member picker for that spot.
- **A sticky "Remind all 3" button.**
- **Rate limit:** at most one manual reminder per person per duty per day.

**Admin service methods** (propose them first):
- `AdminTodo::for(User $admin): AdminTodoList`. Read-only. It returns ordered items, each with a type code, a title key, a detail, a due date and the action route. It also returns the week fill stats. **Branch-scoped only through the existing central scoping.**
- `DutyRosterService::unanswered(Branch $branch, int $olderThanHours = 48): Collection`
- `DutyRosterService::remind(DutyAssignment $duty, User $by): void` (rate-limited, throws a typed error when limited)
- `DutySwapService::approvalChecks(CoverRequest $req): array` (pure function; used by the screen and the tests)

**Admin tests (required):**
- an admin of branch A never sees branch B's items, spots, people or cover requests on any of these screens or endpoints;
- a member can't open any admin page or endpoint (403, or a redirect to their dashboard);
- the "Needs you" order is correct;
- the Undo on approve cancels the notification;
- the reminder rate limit works;
- the picker never lets you pick an away person (server-side check, not just a disabled button).

---

## Flow 5: Plan the whole month (admin), "5 steps, once a month"

This is the main way admins build the roster. The week board and "Fill it for me" for a single week stay as quick fixes.

**Roster home (month view)**
- Month arrows with "December 2026 · 18 services".
- **A status card:**
  - **Draft · not sent yet** or **Published**;
  - "45 of 52 spots filled", with a progress bar (with an `aria-label`);
  - one button, **Continue planning** or **Plan January**.
- **A list of service days.** Each day shows the weekday and date, plus one chip per service: **Full** (check) or **"2 empty"** (alert). Tapping a day opens that day's spots with the member picker.
- **Sticky bar:** **Share** and **Plan [next month]**.

**The plan wizard: Services → Who is away → Fill fairly → Review → Publish.** It shows "Plan December · Step 2 of 5 · Who is away" with a progress bar. The admin can leave at any step and come back: the draft is kept.

1. **Services.**
   - List the month's services, generated from the repeating services through the existing `EventGenerator`. This is "Create this month's services" in plain words.
   - Each service is a checkbox row ("Every Saturday, 5:30 PM · 4 dates · 5 roles"). Unticking one skips those dates.
   - **"Add a special service"** (Christmas Eve, New Year, outreach) asks for a date, a time and roles, starting from the roles of a similar service.
2. **Who is away.**
   - **"Ask everyone"** sends members a one-tap signed link: "Which dates can't you serve in December?" The page is a grid of big date buttons (at least 48px) that members tap to mark away, then **Send my answer**.
   - **Save the answers into the existing availability data** (`duty-availability.md`). Don't make a new table if the existing one can hold date-based "away" entries. **Ask me if it can't.**
   - The admin sees "14 of 20 answered" with a progress bar and an "Answer by Fri" deadline. People who don't answer count as free.
   - **Skip** is allowed.
3. **Fill fairly.**
   - Run a month version of the suggestion logic: `suggestMonth(Branch, month)`, reusing the `suggestWeek` rules (not away, no double booking, trained, fewest duties).
   - **Show a fairness chart:** duties per person as horizontal bars, with a "Fair: 2–4 each" pill.
   - **Rules in plain words, as switches:**
     - "At most 1 duty per week each" (default on);
     - "No two Sundays in a row" (default on);
     - "Keep trainees with a trainer" (default off; only if training data is on `main`).
   - **Fill again** re-runs with the new rules.
   - Spots that couldn't be filled are shown in an amber card with the reason ("Not enough trained people for Christmas Eve stage").
4. **Review.**
   - A filter: **Needs you (3)** / **All 18**.
   - Each service card shows role → name, with empty spots as an amber "Pick someone". **Change people** opens the picker.
   - Nothing has been sent yet.
5. **Publish and share.**
   - **Publish** sends each person their dates by text/email/app, using the one-tap answer link from Flow 2. **Save draft** keeps it unsent.
   - **After publishing, any change notifies only the affected people** ("Your Dec 14 duty changed").
   - **Share in the team group chat:**
     - **Image:** a clean roster image in the brand style (date, service, names). Render a print-friendly Blade view; **ask me before adding any image-export package**. Otherwise use the browser's own share/print.
     - **Copy text:** plain text formatted for Viber/Messenger, e.g. "Sun 7 · 8 AM: Rico, Carlo, Jun".
     - **Print:** a print stylesheet, A4, black on white.

**Repeating services (rare setup)**
- "Your usual week": one card per repeating service with the day, the time, "arrive 45 min early", and the role tags, plus an edit button.
- **"Add a repeating service"** (e.g. a monthly youth night).
- "Changes apply to months you haven't planned yet."
- **Reuse whatever `EventGenerator` already uses for templates.** This screen can stay in Filament if that's simpler, but with the same plain labels.

**Schema questions to ask me first (don't decide alone):**
- **Where the "Draft / Published" state of a month lives.** It could be a flag on the existing events or duty records, or a small new table. Propose the smallest option.
- **Where the fairness rule switches are saved.** Per branch, or just per run.
- **An "availability request round"** (deadline, who was asked), if the existing availability tables can't hold it.

**Service methods** (propose them first):
- `EventGenerator::previewMonth(Branch $branch, CarbonImmutable $month): Collection` (read-only)
- `EventGenerator::createMonth(Branch $branch, CarbonImmutable $month, array $skip, array $specials): CreateMonthResult`
- `DutyAvailabilityService::requestAway(Branch $branch, CarbonImmutable $month, CarbonImmutable $deadline): AvailabilityRound`, or reuse what exists
- `DutyRosterService::suggestMonth(Branch $branch, CarbonImmutable $month, FairnessRules $rules): MonthSuggestion` (read-only)
- `DutyRosterService::publishMonth(Branch $branch, CarbonImmutable $month): PublishResult`, which notifies people and is idempotent
- `RosterExport::text(...)` / `RosterExport::printView(...)`

**Tests:**
- `previewMonth` matches the repeating services and skips unticked ones;
- away answers from the one-tap link save correctly and are branch-scoped;
- `suggestMonth` never picks away or double-booked people, and respects each rule switch;
- the fairness spread is within the expected range on seeded data;
- **publish** notifies everyone once, and **changes after publish** notify only the affected people;
- a member can't open the planner or any admin endpoint;
- branch A never sees branch B.

---

## UX rules for all flows

- **One main action per screen.** Huge buttons, at least 56px for main actions and 44px for everything else.
- **Works at 360px.** Form inputs use 16px text.
- **Every status shows color + icon + word:** Said yes / Waiting / Can't make it / Empty / Covered.
- **Warm, short, Tagalog-friendly copy.** Use people's names ("Carlo said yes!"). Numbers are written as words a person says ("in 4 days").
- **Undo toasts** instead of confirm dialogs for small actions. Confirm only "Send now" and "Approve".
- **Dates and times** in Asia/Manila, e.g. "Sat, Dec 13 · 5:30 PM · arrive by 4:45 PM".
- Use the console brand tokens. Light and dark mode.
- **Branch scoping only through the existing central scoping.** No new `where('branch_id')`.
- **Use the existing tables wherever possible. Ask before any schema change.**

---

## UI/UX: use the UI UX Pro Max skill (required)

**Install it once in this project.** Python 3 must be installed; if it isn't, ask me instead of installing it yourself.

```
npx -y ui-ux-pro-max-cli init --ai claude
```

This adds `.claude/skills/ui-ux-pro-max/` (plus a few related design skills). Commit the skill folder only if I say so. Otherwise add it to `.gitignore`.

**Before building any screen, run the skill and save the result:**

```
python3 .claude/skills/ui-ux-pro-max/scripts/search.py "church volunteer scheduling roster mobile" --design-system -p "COG Audio Ministry" --persist --page "duties"
python3 .claude/skills/ui-ux-pro-max/scripts/search.py "bottom sheet form validation touch" --domain ux
python3 .claude/skills/ui-ux-pro-max/scripts/search.py "form validation responsive layout" --stack html-tailwind
```

**Use from its output:**
- **Style: "Accessible & Ethical"**: high contrast, 16px+ text, visible focus, reduced motion, semantic HTML.
- Its UX rules and its pre-delivery checklist.

**Do NOT use** its suggested purple palette or its serif fonts. **Our console brand tokens and fonts stay:** Schibsted Grotesk for text, JetBrains Mono for small labels, navy/sky in dark mode, slate/sky in light mode. Record this override in `design-system/cog-audio-ministry/MASTER.md`.

**UI rules for these screens:**
- **No emojis anywhere:** not as icons, not in buttons, not in notification texts. Use one SVG icon set (Lucide via `blade-lucide-icons` **only if I approve the package**; otherwise inline SVG Blade components in `resources/views/components/icon/`). Icons are 20px, stroke 2, `aria-hidden="true"` and next to a text label.
- **Layout:**
  - an app bar with a 44px back button and a short title;
  - a "Step 2 of 3 · Check" label with a segmented progress bar;
  - scrolling content;
  - **a sticky bottom action bar in the thumb zone**, with the main button (52px tall, full width) and at most one secondary action.
- **Sizes:**
  - touch targets **at least 44×44px**, with **at least 8px between targets**;
  - body text 16px, secondary text 13.5–15px, inputs 16px.
- **Choices:**
  - choice cards act as radio buttons or checkboxes (`aria-pressed` / `role="checkbox"` + `aria-checked`), with a clear selected state (border + tint + check);
  - mark the suggested option with a small "Recommended" tag, not color alone.
- **Status pills:** icon + word + color, kept on one line (`white-space: nowrap`), using `role="status"` for live updates. Announce meaningful text ("2 said yes"), never a bare number.
- **Forms:** validate on blur, with an inline error under the field linked by `aria-describedby`. On a failed submit, put a focusable error summary at the top.
- **Feedback:**
  - toasts auto-hide after 3–5 seconds and offer Undo for small actions;
  - loading uses a stable skeleton with `aria-busy`, never a flicker spinner;
  - every list has a helpful empty state with one action.
- **Focus and motion:**
  - a visible 3px focus ring on everything clickable, plus `cursor-pointer`;
  - hover/press transitions of 150–300ms, all inside `prefers-reduced-motion: no-preference`.
- **Contrast:** light-mode text contrast is **at least 4.5:1**. Check the muted greys and the status colors in both modes.
- **Secure-link pages** show a small lock badge ("Secure link for Juan"), so members trust a page they reached without logging in.

**Pre-delivery checklist** (run it for every UI slice, and paste the results in the slice notes):
- [ ] No emojis as icons or in copy
- [ ] cursor-pointer on all clickable elements, hover/press 150–300ms
- [ ] Contrast ≥ 4.5:1 in light mode (and checked in dark)
- [ ] Visible keyboard focus, logical tab order, Esc closes sheets
- [ ] prefers-reduced-motion respected
- [ ] Text and pills reflow without clipping at 200% zoom
- [ ] Screenshots at 360, 375, 768, 1024 and 1440px in light and dark

---

## Plan, slices and tests

**Deliver first:**
1. The mini spec `brain/Features/duty-easy-flows.md`.
2. The slices in `brain/Tasks/`, about 5 files or fewer each.
3. A 3 to 5 bullet plan.
4. The proposed public methods.

**Then wait for my OK.**

**Suggested order:**
- **v1:** Flow 2 (one-tap answer and the shared answer logic), then Flow 3 (suggest, ask, first-yes-wins, tracker).
- **v2:** Flow 4 (Admin Home "Needs you", the picker, approve with checks, no-answer follow-up).
- **v3:** Flow 1 (suggest week, check, send, reminders) and the simplified week board (4b).
- **v4:** Flow 5, the monthly planner (month view, 5-step wizard, share/print, repeating services). Ask the schema questions before starting v4.

**Branch:** `feature/duty-easy-flows`, from `main` or stacked on `feature/duty-ux-simple` if it needs that code (say which).

**Tests for every slice:**
- the happy path;
- an **authorization failure**: a member from branch A, or someone with another member's link, can't answer or see branch B's duty;
- for signed links: tampered, expired, wrong member, and answering twice;
- **first-yes-wins under concurrency**: two acceptances, and exactly one wins;
- `suggestWeek` and `suggestCovers` never return away or double-booked people;
- a browser check at 360px and at desktop width, in light and dark mode.

**After each slice:** Pint, the reviewer agent, fixes, then commit.

**Don't push if anything fails. Tell me what failed even in other features, not only these.** Never merge into `main` without my OK. Update the brain (spec, decisions, glossary, roadmap) at the end.
