# Live notification pop-up (polling)
Status: built + reviewed 2026-12-04, committed on `feature/duty-response-alerts` (ed6e3d6), in `qa/full-check`, NOT merged to main (owner merges); owner browser check pending; builds on [[duty-response-alerts]]. Decisions: [[live-notifications-decisions]] (NEEDS OWNER CONFIRMATION)
Phase: post-v1
Goal: A signed-in member or admin sees a new notification within about 20 seconds without reloading: the bell badge updates and a small pop-up (toast) shows it.
Users: member | branch-admin | super-admin (visitors never get it)

## Interface (owner-approved plan, 2026-12-04)
- Route: `GET /notifications/live`, name `notifications.live`, middleware `auth` + `throttle:live-notices` (per user: 12 requests a minute; polling every 20s uses 3).
- Params: `after` (optional, UUID): the id of the newest notification the page already knows.
  Database notification ids are UUIDs (not ordered), so "newer than" means `created_at >= created_at of the "after" notification`, excluding that id itself.
  Notifications sent in the same second as "after" are returned too; the page keeps a list of ids it already knows (all ids sharing the newest second at page load, plus every id it has seen) and never toasts one twice.
  If `after` is not one of the user's own notifications (deleted, or someone else's), no items are returned and `latest` resyncs the page.
  Without `after` (the user had no notifications when the page loaded), the newest items are returned.
- Response 200 JSON: `{ unread: int, latest: ?string, more: bool, items: [{ id, title, text, url, sent }] }`
  - `more`: true when more than 5 were new since "after"; the page adds one "More new notifications came in. See all" pop-up linking to `/notifications`.
  - Usually 3 queries per check (anchor, items, unread); `latest` is items[0] or the anchor.
  - `unread`: the user's unread count. `latest`: id of the user's newest notification (next `after`).
  - `items`: newest first, at most 5, only the signed-in user's own notifications.
  - `title` = the notification message, `text` = the second line (duty time "Duty: Sat, Dec 6, 5:30 PM" or "Wants to serve in: X"), empty string when none. Same logic as the bell item (`App\Support\NoticeText`, one place).
  - `url` = `notifications.read` (POST, marks read and redirects to the notification's safe target). `sent` = ISO 8601 (app timezone).
- Errors: 401 JSON for guests (`Accept: application/json`; a browser visit redirects to login), 422 when `after` is not a UUID, 429 when over the limit.
- Module: `App\Support\LiveNotices` (`snapshot(User)` for page load, `since(User, ?string $after)` for the route). Controller only calls it.
- Front end: one Alpine store `notices` (unread, poller) + one `liveNotices` component (toast stack) per page. Bells only read the store, so two bells on a page never start two pollers. Script is inline (`x-live-notices.script`) so it works in the site (Vite Alpine) and in Filament (Livewire's Alpine) without a new bundle.

## Design note
- Screens: every signed-in page: member dashboard and other app pages (`layouts/app`), admin Blade pages (`/dashboard` for admins, `/roster` week board via `x-admin-layout`), every Filament page incl. the `/admin` home (render hooks `STYLES_AFTER` for the script, `BODY_END` for the toast stack).
- Toast: flat card, 1px border, `rounded-console`, surface bg, small `signal` LED dot + mono label "New", title (semibold, 2 lines max), one line of text (1 line, truncated), "Open" (marks read, goes to it) and a close button (44px). Auto-hide 8s, paused while hovered or focused. Max 3 stacked, newest on top.
- Phone 360: stack at the top, full width with 12px margin. Tablet 768 / PC 1280: top-right, 384px wide.
- States: polling paused while the tab is hidden; back on the tab it checks at once only if the last check is more than 10s old; polling stops after 15 min with no pointer/key/scroll/touch activity (so an open tab does not keep the session alive forever) and checks at once on the next activity; 401 stops; 429 waits 60s; network/server errors back off (40s, 80s ... max 5 min). No toast for notifications that existed when the page loaded.
- Escape closes the newest pop-up (not while a dropdown/menu is open). "Open" reads the CSRF token from the page meta at submit (`@csrf` fallback). The page remembers at most 50 seen ids. `destroy()` clears timers and listeners and frees the store.
- Tagalog strings for the `live` group are in `lang/tl/terms.php`, marked TODO owner check.
- Accessibility: container `aria-live="polite"`, close button labelled, focus rings, reduced motion = no slide (fade only via no transition).
- Light + dark: tokens only (`surface`, `border`, `text`, `body`, `signal`, `primary`).

## Screens / routes
- `GET /notifications/live` (`notifications.live`).
- Bell (`x-notification-bell`, both variants): badge and aria-label follow the store; dropdown shows "New notifications. See all" when more arrived after load.

## Data changes
None.

## Permissions
`auth` only; always scoped to `$request->user()->notifications()`; never another user's.

## Out of scope (parked in [[Backlog]])
Websockets / Reverb, live week board grid refresh, browser push notifications, live refresh of the bell dropdown list.

Tasks: [[live-notifications-tasks]]
Notes / decisions: progress in `brain/Reports/live-notifications-progress.md`

QA 2026-12-04/05 ([[qa-full-decisions]], [[qa-full-progress]]):
- Escape closes the open live pop-up (guard is pop-up only; the Escape handler was tightened after a browser check on `/admin`, QA step 3C and 3D reviewer fixes). Bell and menu carry `aria-haspopup`. NEEDS OWNER CONFIRMATION.
- "Send message" button aria-label fixed; activity link tap target raised to 44px (`527a4fa`).
- Bell label reads "Notifications, 9+ unread" above 9 unread (axe label-content-name-mismatch). NEEDS OWNER CONFIRMATION.
- Owner browser check still pending. Tagalog `live` strings still TODO owner.
