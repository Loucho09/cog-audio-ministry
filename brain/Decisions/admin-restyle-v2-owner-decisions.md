# Admin restyle v2: open owner decisions (taken for release/v1)

Status: **NEEDS OWNER CONFIRMATION**
Date: 2026-12-04
Source: [[admin-restyle-v2]] report, "Needs owner (combined)" list. Run: [[release-v1]].

The release run brief says: take the option the report recommends; if none, take the plainest and simplest option. The report gave no explicit recommendations, so every item below keeps what is already built (no further code change). Each is reversible in one small commit.

| # | Question | Taken | Why |
|---|----------|-------|-----|
| 1 | `warning` badges orange instead of "Waiting grey" | Keep orange | Built, tested, matches the design lock; orange is not amber |
| 2 | Delete unused `preview-site-link.blade.php` | Deleted | Already done in 67438b4 (unused view) |
| 3 | PC sidebar user menu at the bottom | Keep | Plainest: Filament default place, no new menu |
| 4 | Branch-admin Members header "Review join applications" | Keep | Branch admins cannot create members by hand; the button points to the real path |
| 5 | Row button wording Members "Open", Join "Review"/"Open" | Keep | Plain words, already in tests |
| 6 | Draft announcements orange or grey | Keep orange | A draft needs action (publish or delete) |
| 7 | Reports without a filled header button | Keep | Downloads stay on each card; no extra button |
| 8 | Week board colours to design-lock orange | Keep current (red only for covers) | Plainest: no change to an older owner decision and its tests |
| 9 | Events "Starts" without year; loan dates without time | Keep | Fits phone rows; year is obvious for upcoming events |
| 10 | Training levels: "Still learning" grey, "Can do with help" orange | Keep | Built and tested |
| 11 | "Being fixed" gear uses dark red problem pill | Keep | It is a problem state |
| 12 | Branch-admin Skills header shows "Add training" | Keep | Built and tested |
| 13 | Services "Ended" grey | Keep | Ended needs no action |
| 14 | Shared gallery "View", shared team greyed "Edit" + tooltip | Keep | Already guarded by policy and tests |
| 15 | Delete `tests/Feature/Admin/TmpProbeTest.php` | Deleted | File no longer exists on the branch |
| 16 | Sticky Save band on phones | Keep | Save is always reachable on long forms |
| 17 | Users role select shows raw role names | Keep raw names | Roles UI is owner-only territory; changing it touches roles (ask first rule) |
| 18 | Sentence-case titles and renamed field labels (S7) | Keep | Matches the plain-words glossary |

To change any of these, say the number and the new choice.
