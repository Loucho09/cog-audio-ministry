# Easy duty flows: slices
Spec: [[duty-easy-flows]] · Brief: `docs/easy-duty-flows-prompt.md` · Branch: `feature/duty-easy-flows`
Status: waiting for owner OK. Nothing is built.

Every slice: tests first for rules, happy path + authorization failure, Pint, `npm run build` when the UI changes, reviewer agent, fixes, commit. Every UI slice also runs the pre-delivery checklist + screenshots (360/375/768/1024/1440, light/dark) and pastes the results under the slice. A slice marked **needs Qn** waits for that schema answer.

## v1: Flow 2 (one-tap answer) + Flow 3 (cover)
- [ ] **S1 Answer rules.** `respond()`: idempotent repeat answer; change allowed until 24 h before, then `AnswerLocked`; `DutyLinks::answer()` signed URL (expires at the sooner of 7 d or the start). Files: DutyRosterService, Support/DutyLinks, Exceptions/AnswerLocked, config/ministry.php (`arrive_before_minutes`), tests.
- [ ] **S2 One-tap answer page.** Signed routes `/a/{assignment}` (show/yes/cant), friendly expired page, lock badge, throttle. Files: routes/web.php, DutyLinkController, views duty-link/show + expired, tests (tampered, expired, wrong member, twice, other branch).
- [ ] **S3 After yes + message.** Thanks screen, one-duty `.ics` (reusing the existing services `.ics` builder), "Oops, I can't anymore"; `DutyAssigned` mail/in-app text + link; the dashboard duty card calls the same service. Files: controller, view, DutyAssigned, duty-card, tests.
- [ ] **S4 Cover rules (needs Q1, Q3 optional).** `suggestCovers`, `ask`, `acceptCover` (first yes wins, row lock), `declineAsk`; close the other asks. Files: DutySwapService, model DutySwapAsk + migration, Support/CoverSuggestion + CoverResult, tests (concurrency: 2 accepts, exactly 1 wins; never away or double-booked).
- [ ] **S5 Cover screens.** "I can't" → reason → Find someone / Just tell the admin → who (5 suggestions, multi-select) → asked person's signed page; tracker wording. Files: CoverFlowController, 3 views, routes, tests.
- [ ] **S6 Cover expiry (needs Q5).** `expireDue()` scheduled every 5 min: 24 h before, notify the member once + an admin inbox item. Files: DutySwapService, SwapStatus, command + console.php, DutySwapUpdated, tests.

## v2: Flow 4 (admin daily work)
- [ ] **S7 AdminTodo v2.** `AdminTodoList` (items in urgency order, week stats, "All good" lines); "no answer 2+ days" kind; gear-late only from equipment loans. Files: AdminTodo, Support/AdminTodoList, lang/en/terms.php, tests (order, branch A never sees B).
- [ ] **S8 Admin Home UI.** Greeting, This week ring (`aria-label`), Needs you list, All good, empty state, bottom nav with badges, visitor eye (SitePreview). Files: dashboard-admin, admin-todo partial, components bottom-nav + progress-ring, tests.
- [ ] **S9 Picker bottom sheet.** `WeekBoard::pickerGroups()` (Best fit / Available with warnings / Not available / guest); dialog a11y (focus trap, Esc, return focus); server refuses away. Files: WeekBoard, component picker-sheet, board view, controller, tests.
- [ ] **S10 Approve a cover.** `approvalChecks()` (pure); approve screen; notification sent only after the Undo window (delayed job that checks the swap is still approved); signed admin link. Files: DutySwapService, CoverApprovalController, view, job, tests (Undo cancels notification).
- [ ] **S11 No answer yet (Call needs Q2).** `unanswered()`, `remind()` (1 per person per duty per day, `ReminderRateLimited`), Remind all, Call `tel:`, Replace → picker. Files: DutyRosterService, controller, view, exception, tests.
- [ ] **S12 People list.** Read-only `/people` branch member list (Filament stays for editing). Files: route, controller, view, policy check, tests.

## v3: Flow 1 (fill a week) + 4b (simplified board)
- [ ] **S13 suggestWeek.** Read-only `WeekSuggestion` with reason codes (labels in `lang/`); rules: not away, not double-booked, trained (when Q3), fewest duties this month, least recently in the role; empty with reason when nobody fits. Files: DutyRosterService, Support/WeekSuggestion + SpotSuggestion, lang, tests.
- [ ] **S14 Start + Check screens.** 3 choices; Check list grouped by service with reasons; draft in the session; picker reuse; checklist. Files: FillWeekController, 2 views, routes, tests.
- [ ] **S15 applyWeek + Send.** Transaction, re-check at save, skip + report conflicts; Send now / Save, send later; results card ("2 said yes · 5 waiting · 0 can't"). Files: DutyRosterService, Support/ApplyResult, view, controller, tests.
- [ ] **S16 Auto follow-up (needs Q4).** `nudgeUnanswered()` in the reminder run: one reminder at 48 h; at 72 h the inbox shows "No answer from Juan". Files: DutyReminderService, DutyReminder, AdminTodo, tests.
- [ ] **S17 Simplified week board.** Service chips with status, dashed empty rows + Pick, sticky Copy last week / Fill empty. Files: board view, WeekView, components, tests.

## v4: Flow 5 (plan the month). Ask Q7 before starting; detail these slices then.
- [ ] S18 Month view + wizard shell (draft kept in `roster_months`)
- [ ] S19 Step 1 Services: `previewMonth` / `createMonth` (+ special services)
- [ ] S20 Step 2 Who is away: `requestAway` + signed date grid → `member_unavailabilities`
- [ ] S21 Step 3 Fill fairly: `suggestMonth(FairnessRules)` + fairness chart + rule switches
- [ ] S22 Steps 4–5 Review + `publishMonth` (idempotent; later changes notify only the affected people)
- [ ] S23 Share: `RosterExport::text()` / `printView()` + A4 print stylesheet
- [ ] S24 "Your usual week" (repeating services, plain labels; Filament is OK)

## Blocked
(none yet)
