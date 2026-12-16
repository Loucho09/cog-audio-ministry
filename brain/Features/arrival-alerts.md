# Church arrival alerts

A short welcome on a member's phone when they arrive near one of our churches. It is a welcome, not attendance (the church keeps its own duty check-in).

- **Member:** turns it on or off in Settings (`PATCH /settings/arrival-alerts`, `users.arrival_alerts`, off by default). The app then asks the phone for location.
- **Church (super-admin, Branches > Arrival welcome):** on or off, 50 or 100 meters, at most once every 6, 12, 24 or 72 hours, optional title, message and link (`/page` or `https://`). Uses the branch's map pin; no pin, no alert. Blank copy uses `lang/*/arrival.php`.
- **App API (`routes/app.php`, phone key, `throttle:app-phone`):**
  - `GET /app/arrival-areas` → `{on, areas: [{id, latitude, longitude, radius}]}`; empty while the member has it off.
  - `POST /app/arrivals {church}` → `{show: true, title, message, link}` or `{show: false}`. One welcome per member and church in the cooldown; a cache lock stops a double send.
- **Privacy:** the phone watches the areas itself. The site stores only `church_arrivals` (member, church, time), pruned after 90 days. Never a location.
- **Apps:** Android (geofencing) and iOS (region monitoring) come in their own PRs.
- Code: `App\Services\ArrivalAlerts`, `ArrivalPhoneController`, `ChurchArrival`, tests in `tests/Feature/ArrivalAlerts`.

## Website check (iPhone home-screen app, 2026-12-16)
- The owner chose not to pay for the Apple Developer Program, so iPhone members use the site from the home screen. A web page can't watch location in the background, so on iPhone the welcome shows only while the site is open.
- `components/arrival-check` (in `layouts/app`): only for a member with alerts on and churches to watch. It puts the areas on the page; `resources/js/arrival-check.js` compares the phone's position with them on the phone and posts only the church id to `POST /arrival` (signed in, `throttle:20,1,arrival-web`), which uses `ArrivalAlerts::arrivedFor()`, the same cooldown and table as the apps.
- Never asks for location by itself: only "Allow location" in Settings > Church arrival alerts does. Once allowed, it checks while a page is open and on screen, and stops after the first church. Never runs inside the Android or iPhone app.
- Tests: `tests/Feature/ArrivalAlerts/ArrivalWebTest.php`, `tests/js/arrival-check.test.mjs`.
