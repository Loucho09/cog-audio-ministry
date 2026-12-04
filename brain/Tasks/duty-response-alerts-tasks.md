# Duty response alerts: tasks
Spec: [[duty-response-alerts]]
Branch: `feature/duty-response-alerts` (from `release/v1`, until v1 is merged into main)

- [x] S1 Exact time on notifications: `x-notification-item` shows "Sent <date, time>"; `DutyAssigned` stores the duty start and shows it in bold. Tests. (~4 files)
- [x] S2 `DutyAccepted` notification to branch admins from `DutyRosterService::respond()`, lang strings, mail. Tests: accept notifies own-branch admins only; decline still sends `DutyDeclined`. (~5 files)
- [x] S3 Migration `announcements.recipient_id` (nullable FK) + model + policy + branch scope; private message visible only to the recipient. Tests: cross-branch 403, other members cannot see it. (~5 files)
- [x] S4 Private pin: `AnnouncementPins` scope per recipient, `pinnedFor` puts it first, member home pinned card, notification + email on publish. Tests. (~5 files)
- [x] S5 Filament Announcements form: "Only for this member" select (own-branch members), prefill from the `?recipient=&assignment=` query string. Tests. (~4 files)
- [x] S6 Admin home: waiting/declined rows show "No answer yet" / "Can't" + Email (mailto) + "Send message" link (phone, tablet, PC, light + dark). Tests. (~5 files)
- [x] Review (`reviewer`), fix, brain record (`brain-keeper`). Done 2026-12-04: no blockers; 4 should-fix and 2 nits fixed with tests. Decisions in [[duty-response-alerts-decisions]].
