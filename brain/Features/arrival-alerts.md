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
