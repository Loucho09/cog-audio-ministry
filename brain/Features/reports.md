# Reports
Status: done, merged to local main (not pushed) (2026-12-01); owner browser check pending
Phase: 6
Goal: Give admins a simple picture of how duties are going: who replied, who said yes, who couldn't make it, and how many people serve in each duty type, with a CSV download for each table.
Users: branch-admin (own branch only), super-admin (all branches, can filter by branch)

Screens / routes:
- Filament page `/admin/reports` ("Reports", navigation group "Roster").
- Period filter: This month (default), Last month, Last 3 months, Custom (from / to dates). Based on `events.starts_at`.
- Branch filter: super-admin only (All branches or one branch). Branch-admins always see their own branch.
- Totals strip: Total duties, You're serving (accepted), Can't make it (declined), Please reply (no reply yet), Covered (swapped / looking for cover). Labels come from `lang/en/terms.php`.
- Table 1 "By member": member name (guests grouped as "Guest: <name>"), total duties, accepted, declined, no reply, covered, reply rate %.
- Table 2 "By duty type": duty role, total duties, people serving (distinct members), accepted, declined.
- "Download CSV" button per table. Same filters, same rows.

Interface (module `App\Services\DutyReport`, deep module; the page only calls this):
- `totals(User $viewer, ReportFilter $filter): array<string,int>` keys: total, accepted, declined, no_reply, covered.
- `byMember(User $viewer, ReportFilter $filter): Collection<ReportRow>`
- `byDutyRole(User $viewer, ReportFilter $filter): Collection<ReportRow>`
- `csv(User $viewer, ReportFilter $filter, string $table): StreamedResponse` (`$table` = members | duty-roles; unknown value throws InvalidArgumentException).
- `App\Support\ReportFilter` value object: `from`, `to` (CarbonImmutable, inclusive days), `branchId` (?int). Static `fromPreset(string $preset)`; `to < from` throws InvalidArgumentException; range capped at 366 days.
- Scoping: every query starts with `DutyAssignment::query()->visibleTo($viewer)`. A branch-admin's `branchId` filter is ignored (always their own branch). Members get nothing (page denies access).
- Status mapping: accepted = accepted; declined = declined; no_reply = assigned; covered = swap_requested + swapped.

Data changes: none (no migration).
Permissions: page `canAccess()` only for `hasAdminAccess()` users; members/visitors get 403 / redirect like other panel pages. CSV cells escaped against formula injection (prefix `'` when a cell starts with = + - @).
Out of scope (v2, parked in Backlog): real attendance marking (needs a new column), charts, equipment and training reports, scheduled email reports.
Tasks: [[reports-tasks]]
Notes / decisions: v1 uses reply data only because there is no attendance field (decided 2026-12-01 in autonomous run, owner can revisit).

## Build notes
- 623d3ca: `DutyReport` service and `ReportFilter` (branch scoping, safe CSV).
- 29b25ad: Filament page `/admin/reports` (filters, totals, two tables, CSV buttons).
- 7fa5f82: review fixes: strict Y-m-d dates, notification on bad period, single memoised query with events join, UTF-8 BOM, CSV escaping after ltrim, "Unknown" member and duty fallbacks, 366-day cap fix.
- 4a18802: `PastDutySeeder` (about 6 weeks of past duties per branch, local and testing only).
- Judgment calls:
  - Members are redirected from the page; the service throws `AuthorizationException` for non-admins.
  - "People serving" = distinct member accounts with non-declined duties; guests excluded.
  - Reply rate = (total − no reply) / total.
  - "Last 3 months" = 3 months ago to today.
- Tests: 28 report tests; full suite 1603 pass, 1 skipped.
