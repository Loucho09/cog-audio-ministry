# Live notifications: decisions
Date: 2026-12-04
Status: NEEDS OWNER CONFIRMATION (all items below; built as described, owner has not yet checked in browser)
Related: [[live-notifications]], [[duty-response-alerts]], [[duty-response-alerts-decisions]], [[release-v1]], [[no-csp-v1]], [[Backlog]]

1. **Polling instead of websockets.** NEEDS OWNER CONFIRMATION. The page asks `GET /notifications/live` every 20 seconds. No new package (owner brief). Rate limit 12 requests a minute per user (polling uses 3). Websockets (Laravel Reverb) parked in [[Backlog]].
2. **Inline Blade script.** NEEDS OWNER CONFIRMATION. The script (`x-live-notices.script`) is inline, so it runs with the site's Alpine and Filament's Alpine, with no new Vite entry. When a Content-Security-Policy lands it needs a nonce or hash (same as the theme script, see [[Backlog]] and [[no-csp-v1]]).
3. **Session timeout.** NEEDS OWNER CONFIRMATION. Polling keeps the session alive while the tab is active. After 15 minutes with no pointer, key, scroll or touch activity, polling stops, so a shared PC still times out. Activity restarts it at once.
4. **"Open" marks read.** NEEDS OWNER CONFIRMATION. Clicking "Open" on a pop-up sends `POST notifications.read`, which marks it read and goes to its target. "Close" leaves it unread.
5. **Limits on screen.** NEEDS OWNER CONFIRMATION. At most 5 new items per check. At most 3 pop-ups on screen (newest on top). If more than 5 arrived, one extra "More new notifications came in. See all" pop-up links to `/notifications`.
6. **Tagalog strings.** NEEDS OWNER CONFIRMATION. The `live` group in `lang/tl/terms.php` is marked "TODO owner check". Listed in [[tagalog-strings]] (item 14).
7. **Ops: a queue worker is required.** NEEDS OWNER CONFIRMATION. `QUEUE_CONNECTION=database` and every notification is queued (`ShouldQueue`). So notifications, and therefore the pop-up, appear only while `php artisan queue:work` runs.
   - Local: run `php artisan queue:work` in a terminal while testing.
   - Production: a Supervisor worker, as in `DEPLOY.md` and `LAUNCH-DAY.md` (repo root), see [[release-v1]].
