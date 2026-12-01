# Simple UX gaps (overnight 2026-12-02)
Status: done (2026-12-02, branch `feature/simple-ux-gaps`, not merged; owner check pending)
Phase: Simple UX follow-up (owner brief `docs/simple-ux-prompt.md`, run rules `docs/overnight-run.md`)
Goal: close the places where the shipped Simple UX phases 1-7 differ from the owner brief. No new features beyond the brief.
Users: member | branch-admin | super-admin

## Gaps found by the 2026-12-02 audit (main @ 465f394)
1. Member-facing text still says "swap" / "Claim" (dashboard "Open swaps in your branch", duty row expiry text, `DutySwapService` error messages).
2. Race messages not as briefed: "Someone already covered this. Salamat pa rin!" (claim race) and "Someone just filled this spot" (week board race).
3. Expired cover text should be "No one could cover in time. You're still on this duty."
4. Member home: no "Borrow or return gear" / "My schedule" shortcuts; empty message lacks the Tagalog line "Wala kang kailangang gawin ngayon. Salamat!".
5. Week board: "Copy last week" returns only a count, no summary of skipped people; no Undo after assigning; no one-service-at-a-time view on phones.
6. User-visible "branch head" (reset-password page, set-password email, NewPasswordController).
7. Forced password change page: reason line should be "For your safety, please set your own password before you start."
8. Brain: claim spec drift, branch-head leftovers in duty-roster / duty-guest-assign (fixed 2026-12-02).

## Interfaces (designed overnight, NEEDS OWNER CONFIRMATION)
- `WeekBoard::copyLastWeek(User $admin, Branch $branch, CarbonImmutable $monday): CopyWeekResult` (was `: int`).
  - `CopyWeekResult` (readonly DTO, `App\Support`): `int $copied`, `int $skippedAway` (marked away for that time), `int $skippedOther` (full, busy elsewhere, said no before), `int $noMatch` (this week's services with no matching service last week). Method `summary(): string` builds "Copied 9 · Skipped 2 (away) · 1 spot had no match".
  - Errors: unchanged (`RosterRuleViolation` when the admin is outside the branch).
- `DutyRosterService::assign()` throws `SpotAlreadyFilled extends RosterRuleViolation` when the spot is full (same old message for Filament). The board shows `terms.board.spot_taken`.
- `DutySwapService::claim()` throws `CoverAlreadyTaken extends RosterRuleViolation` with "Someone already covered this. Salamat pa rin!" when another member claimed first.
- Undo: `DELETE /roster/board/assignments/{assignment}` (`roster.undo`) calls the existing `DutyRosterService::remove()`; only for an assignment still `assigned`, created by this admin less than 10 minutes ago, never told to the member (`notified_at` null). Policy: `delete` on the assignment (existing branch scoping). The toast keeps the Undo button for 5 seconds.

## Screens / routes
- `/dashboard` (member home): shortcuts + wording.
- `/roster` week board: copy summary, race message, Undo toast, phone tabs.
- `/reset-password`, set-password mail, `/password/change` forced page.

## Data changes
None. No migrations.

## Permissions
Unchanged. Undo goes through the assignment policy and `WeekBoard` branch checks.

## Out of scope
- Join duplicate-email wording (kept enumeration-safe, see [[join-duplicate-email-wording]]).
- Phase 5 equipment and Phase 6 training (already merged earlier).
- Backlog items not in the brief.

Tasks: [[simple-ux-gaps-tasks]]
Notes / decisions: [[claim-admins-blocked]], [[join-duplicate-email-wording]], [[simple-ux-principles]], [[duty-ux-simple]]

## Result (2026-12-02)
- All 8 gaps closed except the join duplicate-email text (kept on purpose, [[join-duplicate-email-wording]]).
- Copy summary counts **services** with no match: "Copied 9 · Skipped 2 (away) · 1 service had no match"; other skips read "Skipped N (full or busy)".
- Undo: guard runs inside `DutyRosterService::remove()`'s row lock (optional guard closure), so a duty accepted or sent in between is never deleted. Guest spots can be undone too.
- Phone board: one service at a time, toggle buttons with `aria-pressed`; without JS every service stays visible.
- Duty status labels: `SwapRequested` → "Looking for cover", `Swapped` → "Covered" (also shows in Filament).
- Report: [[overnight-2026-12-02]].
