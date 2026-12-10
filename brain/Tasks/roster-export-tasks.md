# Roster export tasks
Spec: [[roster-export]]. Branch `feature/roster-export`. Built by `feature-lead`, uncommitted until owner says "commit".

- [x] S1 Preacher field: migration `events.preacher`, Event fillable, Add event sheet field + validation (max 60), Filament EventResource field + column, tests.
- [x] S2 Busy rule + multi-assign: admin `assign()` no longer blocks overlap (swaps keep it); WeekBoard candidates state `serving` becomes info (`alsoServing` list), not blocked; `assignMany()` + `POST /roster/assign` with `user_ids[]`; update AssignRulesTest / GuestAssignRulesTest / WeekBoardPhoneTest; new tests.
- [x] S3 RosterExport module: `ScheduleSheet` value object, `sheet()`, `csv()`, preview route (HTML + JSON), download route (csv now), Policy + branch scoping tests, throttle.
- [ ] S3b PDF: code ready (`ScheduleRenderer` + `DompdfScheduleRenderer` + Blade sheet view + fake in tests); owner must run `composer require barryvdh/laravel-dompdf`.
- [x] S4 Board restyle (content only): header, toolbar, step cards, event cards, seats, empty week, legend; Platinum tokens scoped to the roster page; light + dark; 360 / 768 / 1440.
- [x] S5 Picker sheet redesign: multi-select, filters, also-serving lines, inline guest, tray.
- [x] S6 Selection + preview/download sheet: selection bar (kept across weeks), preview fragment, Fit/100%, PNG canvas, add-event sheet restyle.
- [x] S7 Reviewer, fixes, axe, full suite, pint, brain.
- [x] S8 Free slot label per event (AM / PM / Main / Mid / custom) + browser test pass and fixes (2026-12-10).
