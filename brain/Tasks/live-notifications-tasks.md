# Live notifications: tasks
Spec: [[live-notifications]]
Branch: `feature/duty-response-alerts` (uncommitted)

- [x] S1 `NoticeText` (title/text shared with `x-notification-item`), `LiveNotices` module, `GET /notifications/live` + `live-notices` rate limiter. Tests: own only, guest 401, `after`, unread, 422, 429. (~5 files)
- [x] S2 Alpine store + poller + toast stack (`x-live-notices`, inline script), bell badge/aria-label from the store. (~4 files)
- [x] S3 Mount on `layouts/app`, `x-admin-layout`, Filament render hooks; scoped Tailwind content. Tests: rendered on member dashboard, /admin home, /roster, a Filament resource page; not for guests. (~5 files)
- [x] Full suite (1973: 1972 pass, 1 skip), `npm run build`, pint clean.
- [x] `reviewer` run 2026-12-04: no blockers; 4 should-fix done (idle stop after 15 min, `more` flag + "See all" toast, 10s gap on tab return, `destroy()`); nice-to-haves done.
- [ ] Owner browser check (phone, tablet, PC, light + dark). Commit pending owner OK.
