# Easy duty flows
Status: planned (waiting for owner OK on plan, methods and schema questions)
Phase: 4 follow-up (duty roster), built after Phase 7 code-ready
Brief: `docs/easy-duty-flows-prompt.md` (owner, 2026-12-02)
Goal: every duty job is doable in 3 taps or fewer, with no training and no login hunting. The admin fills a week (Start → Check → Send) or a month (5-step planner). A member answers from a one-tap link. A member who can't serve picks people who are free and trained, and the first yes wins.
Users: member, branch-admin, super-admin (visitors never see anything; one-tap links are per member and per duty)
Tasks: [[duty-easy-flows-tasks]]
Notes / decisions: [[simple-ux-principles]], [[Glossary]], [[admins-manage-not-serve]], [[claim-admins-blocked]], [[duty-ux-simple]], [[duty-swaps]], [[duty-availability]], [[duty-notifications]], [[training-records]]

## What already exists (do not rebuild)
- `DutyRosterService::respond()` is the single accept/decline path. `blockerFor()`/`blockersFor()` return `declined|serving|away|null`. `assign()`, `assignGuest()` and `remove()` exist. Decline reasons: work, sick, travel, family, other.
- `DutySwapService`: `askForCover`, `coverCandidates`, `offer`, `askEveryoneInstead`, `coverableBy`, `claim`, `approve`, `reject`, `canDecide`. A cover request (`duty_swaps`) can name **one** person (`requested_user_id`). Expiry is only worked out when the request is read; nothing expires it on a schedule.
- `WeekBoard`: `week`, `candidates`, `copyLastWeek(): CopyWeekResult`, `undoAssign`, `sendToMembers`. The week board is `/roster`; the picker and the Undo toast are inline in `roster/board.blade.php`.
- `MemberTodo::for()`, `AdminTodo::for()`. The admin inbox is a partial on `/dashboard`. `AdminTodo` already has `empty-spots`, `cover-approvals`, `declined-duties`, `join-requests`, `gear-overdue`, `announcement-drafts`.
- `EventGenerator::generate(Branch, from, to)`, `AvailabilityService::mark()` (date + whole_day/am/pm, one row per user per date), `TrainingRecordService::currentSkills()`.
- Notifications: `DutyAssigned`, `DutyDeclined`, `DutyReminder` (day before + 2 h before via `duty:send-reminders`, every 5 min), `DutySwapUpdated`. Channels are database + mail. There is no SMS/Viber channel and no channel interface.
- Central branch scoping: the `BelongsToBranch::scopeVisibleTo()` trait. `SitePreview` ("View site as visitor") exists.
- UI kit: `x-status-pill`, `x-action-card`, `x-step-tracker`, `x-duty-card`, `x-cover-tracker`, `x-modal`, `x-skeleton`, `x-ux-button`, `x-tabler-icon` (inline SVG, no package).
- Training and equipment are merged. But **no link between `duty_roles` and `skills`**, so "trained for this role" cannot be checked yet (see Q3).
- `users` has **no phone column** (see Q2). `events` has **no draft/published state** (see Q7).

## Screens / routes (new unless marked)
**v1 · Flow 2, answer a duty**
- `GET /a/{assignment}` (signed, `throttle:30,1`, no login): one-duty answer page with a lock badge ("Secure link for Juan"), big date, role, time, arrive-by time, who else is serving, plus "Yes, I'll serve" and "I can't".
- `POST /a/{assignment}/yes`, `POST /a/{assignment}/cant` (signed, throttled, idempotent).
- `GET /a/{assignment}/calendar.ics` (signed): one-duty `.ics`.
- Friendly expired page: "This link has expired. Log in to answer", with a login button.
- Logged-in duty card on `/dashboard`: same buttons, same service call.

**v1 · Flow 3, get a cover**
- `GET /a/{assignment}/cover`: the "I can't" step: optional reason, then "Find someone to cover" (recommended) or "Just tell the admin".
- `GET /a/{assignment}/cover/who`: up to 5 suggested people, each with a reason line, then "Ask Carlo" / "Ask all 3"; "Ask everyone in the branch" is a secondary link.
- `GET /c/{swap}` (signed for the person asked): "Yes, I can cover" / "Sorry, I can't"; late taps see "Someone already covered this. Salamat pa rin!"
- Tracker on the member home: Asked → Carlo said yes → Admin OK, plus "You're still on duty until the admin approves."

**v2 · Flow 4, admin daily work**
- `/dashboard` for admins becomes Admin Home "Needs you": greeting, This week card (progress ring + "Fill empty spots" / "Next week"), the urgency-sorted list, "All good", empty state, bottom nav (Home, Roster, People, More) and the visitor eye button.
- Member picker as a bottom sheet (shared by the board, Fill and Replace).
- `GET /roster/covers/{swap}`: approve a cover with automatic checks, Approve / Not this time, a 5-second Undo, plus a signed link from the admin's notification.
- `GET /roster/no-answer`: Remind / Call / Replace per person, plus "Remind all".
- `GET /people`: a simple read-only branch member list (name, status, duties this month). Editing stays in Filament.

**v3 · Flow 1 + 4b, fill a week**
- `GET /roster/fill?week=` with three steps: Start (Fill it for me / Copy last week / I'll do it myself), Check (draft kept in the session), Send (Send now / Save, send later), then a results card.
- Simplified `/roster` board: service chips with status, dashed empty rows with Pick, and a sticky bar with Copy last week / Fill empty.

**v4 · Flow 5, plan the month** (detailed only after the v4 schema answers)
- `/roster/month`, the month view; `/roster/plan/{month}/{step}`, the 5-step wizard; `GET /away/{round}` (signed date grid for members); share as text, a print view, and an A4 print stylesheet; "Your usual week" (repeating services; may stay in Filament with plain labels).

## Data changes: ALL NEED OWNER YES (none made yet)
| # | Change | Why | Without it |
|---|---|---|---|
| Q1 | New table `duty_swap_asks` (`duty_swap_id`, `user_id`, `status` asked/declined/closed, `answered_at`, timestamps; unique swap+user) | "Ask Carlo and Rico" asks several people; "Sorry, I can't" and closing the others' asks after the first yes need a row per person | Only one person or "everyone" can be asked (today's behavior) |
| Q2 | `users.mobile` nullable string(20), edited in profile + Filament | The **Call** button (`tel:`) and any future SMS/Viber | Hide the Call button |
| Q3 | `duty_roles.skill_id` nullable FK to `skills` | "Trained for the role" in Fill, Cover and Approve checks | Show "Training check not available yet" and skip that rule |
| Q4 | `duty_assignments.nudged_at` nullable timestamp | Send the 48 h "no answer" reminder **once**; "reminded once" text | Manual reminders only (rate limit uses the cache) |
| Q5 | `SwapStatus::Expired` enum case (string column, no migration) | The scheduled expiry 24 h before the service, so the member and admin are told once | Expiry stays a read-time label, no message |
| Q6 (optional) | `branches.auto_approve_trained_covers` bool default false | Skip the admin step when the person covering is trained | Admin always approves. **Recommend: later.** |
| Q7 (v4) | New table `roster_months` (`branch_id`, `month` date, `status` draft/published, `published_at`, `rules` json, `away_deadline` date nullable, `away_asked_at`) | Draft/Published, saved fairness switches, the away-request round, in one small table | Can't keep a draft month or show "14 of 20 answered" |

Away answers from the v4 grid go into the existing `member_unavailabilities` (`whole_day`). No new table is needed for them.

## Permissions
- One-tap links: Laravel temporary signed URLs bound to one duty and one member. They expire at the sooner of 7 days or the service start. A tampered, expired or wrong-member link shows the friendly expired page. The page shows only that duty and has no navigation into the app. Throttled. Answers are idempotent. An answer can be changed until 24 h before the service; after that: "Please message your admin."
- All admin screens: `branch-admin` of that branch or `super-admin`, checked in Policies. Queries go through `visibleTo()`, with no new `where('branch_id')`. Members get 403 or a redirect to `/dashboard`.
- The picker refuses away and double-booked people **on the server**, not only with a disabled button.
- Admins never serve or cover ([[admins-manage-not-serve]], [[claim-admins-blocked]]).

## Copy and UI rules
- Glossary words only: cover, "I can cover", spot, duty. Never swap, claim or slot in user text. Enum and table names stay.
- No emojis anywhere. The prompt's "✓" is drawn with the check SVG icon. Icons come from `x-tabler-icon` (existing inline SVG), 20px, stroke 2, `aria-hidden`, always with a label.
- Main buttons are 52–56px tall and other targets at least 44px, with 8px gaps. Inputs use 16px text. Works at 360px. Light and dark.
- Every status shows color + icon + word. Times are in Asia/Manila: "Sat, Dec 13 · 5:30 PM · arrive by 4:45 PM".
- Design reference: `design-system/cog-audio-ministry/MASTER.md` (owner override at the top: our tokens and fonts, not the skill's palette).
- Each UI slice runs the pre-delivery checklist and takes screenshots at 360/375/768/1024/1440 in light and dark.

## Out of scope
- SMS/Viber providers (the notification channel is the plug-in point; ask before any provider or package).
- An image-export package for the roster (use the print view and the browser share).
- Cross-branch covers, guests in covers, drag and drop.

## Open owner questions (besides Q1–Q7)
- **Arrive-by time:** no column holds "arrive 45 min early". Suggest `config/ministry.php` `arrive_before_minutes = 45` (no schema).
- **Approve Undo:** the brief says 5 s, but the board Undo is 8 s (decision [[undo-toast-8-seconds]]). Suggest 8 s everywhere for one rule.
- **Branch base:** stack on `feature/simple-ux-gaps` (it holds `CopyWeekResult` + Undo), or merge gaps into `main` first and branch from `main` (recommended).
