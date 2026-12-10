# Roster export + Week board refresh
Status: built, owner check pending (2026-12-10)
Phase: 7 (post-launch UX)
Goal: Admins pick services on the Week board, preview them as the familiar monthly sheet (yellow table, one block per date, Main/Mid slot columns, PREACHER row) and download it as PDF, Picture or Excel. At the same time the Week board gets the homepage "Clean Platinum" look, a multi-select people picker, and same-day serving is no longer blocked.
Users: branch-admin, super-admin (board, picker, export). Members only see the effect (a preacher name on their duty card, later).
Demo approved by owner 2026-12-10: `docs/design/roster-export/roster-brand.html` (target look and flows; `demo.html` = older plain version).

## Screens / routes
- `/roster` (existing `RosterBoardController@index`), restyled content only (admin shell unchanged):
  - Header: kicker, big "Week of Dec 21", range line "Dec 21 – 27, 2026 · 4 services · 15 of 25 confirmed"; week pill (‹ This week ›), branch pill, "Select week".
  - Step cards 01 Events / 02 Fill spots (meter) / 03 Tell the team, icons, equal buttons ("Copy" label on phones).
  - Event card: date tile, time, name, fill ring, tags (need someone, kind, preacher), seat rows with initials (said yes / waiting / not sent / needs someone + Add), "Select for download".
  - Empty week: "No services this week yet" with the list of regular services it would create; "Create this week's services" (existing generate flow), "Add one event".
  - Selection bar (bottom): "N selected · range · from other weeks", Clear, Preview. Selection kept across weeks (per branch, in the browser).
  - Phones: bottom-sheet popups, full-width selection bar above the existing phone nav, equal-size controls.
- Picker sheet ("Who does Mix man?"): date tile + time + event; "1 of 2 spots picked" dots; search; filters Everyone / Free today / Serving today with counts; people cards (initials, one line: Away / Also 8:30 AM · mix man / N duties this week / Free this week), least busy first; multi-select up to the open spots; inline guest name; footer tray + "Add Kyle" / "Add 2 people".
- Add event sheet: numbered questions, kind cards, name + Preacher (new), date/time, length pill, role steppers, live summary.
- Preview + download sheet: left = file type cards (PDF / Picture / Excel), look swatches (Yellow sheet / Ministry blue), facts (services, people, empty spots); right = page preview with Fit / 100%. Phone: preview on top, sticky Download.
- New routes (auth, verified, Policies, throttled):
  - `GET /roster/export/preview?ids[]=…&look=` → HTML fragment of the sheet (also JSON for the Picture canvas).
  - `GET /roster/export/download?ids[]=…&format=pdf|csv&look=` → file. Picture (PNG) is drawn in the browser from the same JSON, no package.
  - `POST /roster/assign` accepts `user_ids[]` (1..open spots) as well as `user_id`.

## Data changes
- `events.preacher` string(60) nullable (additive). Fillable, shown in Filament EventResource and in the Add event sheet.
- No other tables.

## Rules
- Admin assigning (board): a member already serving at an overlapping time is NOT blocked any more; the picker shows "Also serving <time> · <role>". Away (marked unavailable) and "said no to this duty" still block. Member swaps (`DutySwapService`) keep the overlap rule. Guests: same rule as members (overlap no longer blocks admin assigning).
- Multi-assign is all-or-nothing in one transaction; a full role or a blocked person fails the whole request with a plain message.
- Export only includes events the admin may view (super-admin: any branch; branch-admin: own branch). Unknown or foreign ids = 404/403, never a partial file.
- Sheet layout: one block per date; columns = that date's events in time order (header MAIN SLOT / MID SLOT for the two Sunday slots, else the start time); rows = duty roles in board order; PREACHER row only if any event that day has one; several people in one role joined with " / "; names in upper case, first name only (guests as typed). Title "SCHEDULE FOR THE MONTH OF DECEMBER 2026" (or a range when months differ). File name `cog-audio-schedule-2026-12.(pdf|png|csv)`.

## Interface (module `RosterExport`, seam for the PDF renderer)
```php
final class RosterExport
{
    public function __construct(private ScheduleRenderer $pdf) {}

    /** @param list<int> $eventIds  @throws AuthorizationException|RosterRuleViolation (empty / >60 ids) */
    public function sheet(User $admin, array $eventIds): ScheduleSheet;

    public function csv(ScheduleSheet $sheet): StreamedResponse;
    public function pdf(ScheduleSheet $sheet, string $look): Response; // via ScheduleRenderer (dompdf adapter, fake in tests)
}

final class ScheduleSheet // readonly value object, also ->toArray() for the PNG canvas
{
    public string $title; public string $fileBase; public int $emptySpots; public int $people;
    /** @var list<SheetDay> */ public array $days; // SheetDay{date,label,columns[{eventId,header,preacher}],rows[{role,cells[],gaps[]}]}
}
```
`DutyRosterService` gains `assignMany(Event, DutyRole, list<User>, User $by): Collection` (wraps `assign()` in one transaction). The overlap check moves out of the admin `assign()` path only.

## Permissions
Same as the board: `viewAny Event` to see/export, `update Event` (own branch) to assign. Throttle export routes (30/min).

## Out of scope
- Restyling the admin top bar / rail (stays as today).
- Members downloading schedules.
- Editing the sheet before download (cells are read-only).
- Real .xlsx (CSV opens in Excel).

## Owner decisions (2026-12-10)
PDF via dompdf package; never block overlap for admins (note only), swaps keep rule; branch `feature/roster-export` from `feature/remove-admin-login`; new look on Roster page content only. See [[roster-export-decisions]].

## Built (2026-12-10, branch `feature/roster-export`, UNCOMMITTED, owner check pending)
- S1 preacher field: migration `2026_12_10_100000_add_preacher_to_events_table` (pending on local MySQL).
- S2 admin overlap no longer blocks (also event time moves; member swaps keep the rule). `assignMany` all-or-nothing. `POST /roster/assign` takes `user_ids[]`.
- S3 `RosterExport` + `ScheduleSheet` (`app/Support/Roster`). Routes `roster.export.preview`, `roster.export.download`. `CsvCell` helper shared with `DutyReport`. `ScheduleRenderer` seam: `DompdfScheduleRenderer` when the package is present, else `UnavailableScheduleRenderer` ("PDF download is not set up yet.").
- S4-S6 `roster.css` (`.roster-ui`, `rx-` classes), `roster-board.js`, partials `event-card`, `picker-sheet`, `export-sheet`. PNG is drawn in the browser canvas.
- Review fixes: foreign ids answer like unknown ids (no existence oracle), branch checks before capacity, retry guard, filename sanitize, focus return.
- Differences from demo: empty week keeps "Create this month's services"; filters say "Free that day" / "Serving that day"; length options 1-4h.
- Main/Mid slot rule: a Sunday with exactly two service-linked events gives MAIN SLOT / MID SLOT, otherwise the start time (owner to confirm).
- Tests: full suite 2646 (2644 pass, 2 skip, 0 fail).
- Open items: see "Needs owner: roster export" in [[Backlog]].

Tasks: [[roster-export-tasks]]
Related: [[duty-roster]], [[simple-roster]], [[clean-platinum-theme]]

## Slot label + test pass (2026-12-10, owner request)
- Owner confirmed the MAIN SLOT / MID SLOT rule (Sunday, exactly two weekly-service events, no labels).
- New optional `events.slot_label` (string 30, migration 2026_12_10_110000): Add event pills None / Main slot / Mid slot / AM / PM / Other… (free text), Filament field with suggestions, shown on the board card ("Name · PM"). On the sheet a label becomes the column header as typed in capitals; two equal labels on one day get the time added ("PM · 1:00 PM"); unlabelled columns on a mixed day show the start time.
- Browser test on a scratch SQLite copy (launch.json `app-scratch`, port 8012) found and fixed: week arrows ‹ › stuck on the current week (`$boardUrl` array order), picker cards wider than a 375px phone, "Send to members" wording vs the "Send" button, Picture (PNG) far too wide on days with many services, titles printed as first names (now Bro./Sis./Ptr./Pastor/Rev/Dr/Prof/Mr/Mrs/Ms/Engr/Atty are skipped unless they are the only word).
- Dev-only note: with `npm run dev` the self-hosted fonts 404 from the Vite host (pre-existing; built assets are fine).

## Security audit run-7 and CSV fix (2026-12-10)
- Audit run-7 over `6a6e94a..efb809f`: 0 confirmed, 1 needs_validation, 0 rejected. See [[security-audit-run-7-2026-12-10]].
- Lead `csv-export/fputcsv-backslash-escape-splits-guarded-cell` fixed in e508fa9 (pushed to `feature/roster-export`). A display name such as `A\",=1+1,X` ended the cell early in Excel and LibreOffice, so `=1+1` became an unguarded cell.
- Roster export CSV and duty report CSV now use `fputcsv(..., escape: '')`. Tests: `tests/Feature/Security/CsvUnicodeFormulaTest.php` (2 regression tests, failed before, pass after). Decision: [[csv-writers-rfc-4180-escape]].
- Parked hardening and one flaky test: [[Backlog]] "Parked from security audit run-7".
