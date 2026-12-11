# Phone app step 2: Android app with a loud duty alarm
Status: in progress on `feature/android-app`; approved 2026-12-11; slice 1 (proof) done 2026-12-11; slice 2 (server) built and reviewed 2026-12-12
Phase: 7 (post-launch feature)
Goal: Android members install one COG Audio app. It opens the site, and it rings like an alarm clock before their duty, also when the phone is on silent or offline.
Users: member (admins can use the app, but they have no duties to ring for)
Why: a phone message is easy to miss when the phone is silent. Most members use Android (owner, 2026-12-11).
Related: [[phone-push]], [[phone-push-decisions]], [[regular-volunteers]]

## Approaches
1. **Website + alarm in one app (picked by the owner, 2026-12-11).** The site runs full screen in the phone's Chrome (a "Trusted Web Activity"), and a small Kotlin part does the alarm. Sign-in and phone messages are the ones Chrome already has.
2. Alarm only: a tiny app that only rings. Two icons to explain.
3. App with its own built-in browser: phone messages do not work inside it, so it would need Firebase as an extra service.

## What members see
**Alarm screen** (inside the app, opened from Settings > "This phone", or by holding the app icon):
```
Duty alarm                         On
Rings before every duty you accepted.

Ring this early     ( 2 hours )  1 hour   30 minutes
Next alarm          Sun, Dec 13, 3:30 AM
                    Sunday Service, Sound

[ Test the alarm ]
Not ringing? Let the app run in the background  >
```
**When it rings** (full screen when locked, a banner when the phone is in use):
```
5:30 AM   Sunday Service
Duty: Sound, COG Dasmariñas. Arrive by 5:00 AM.

[ Stop ]      [ Snooze 10 minutes ]
```

## Rules
- Off until the member turns it on. One switch per phone.
- 2 hours early by default; each member can pick 1 hour or 30 minutes. A 5:30 AM service rings at 3:30 AM by default.
- Rings only for accepted duties, the same rule as reminders: regulars count; waiting, declined and "looking for cover" do not.
- Two duties at the same start time ring once.
- The phone keeps the next 30 days of alarm times, so it rings without internet. It gets new times when the app opens, after a restart, and every few hours.
- Right before ringing it asks the site for up to 5 seconds. Duty gone: it stays quiet. No internet: it rings anyway.
- Uses the alarm volume, so silent mode does not stop it. It stops by itself after 5 minutes.
- It cannot ring when the phone is off, the alarm volume is zero, or the app was force-stopped. "Do Not Disturb, total silence" also blocks it.
- A duty given too late for the phone to learn about it has no alarm. The phone message still comes.
- Email, bell and phone messages do not change.

## Server module: `App\Services\DutyAlarm` (the only place that knows about alarm phones)
- `startPairing(User $user, string $challenge, string $browser): string`: a code that works once, for 2 minutes, only for the app that asked. A bad challenge: validation error.
- `pair(string $code, string $verifier): string`: gives the phone its own key. Wrong, used or old code: validation error, always the same words.
- `duties(string $key): array`: the accepted duties of the next 30 days (id, start, arrival time, service, duty, place) in the member's language. Unknown key: throws `UnknownAlarmPhone`.
- `turnOff(string $key): void` (unknown key: throws `UnknownAlarmPhone`) and `turnOffAll(User $user): void`.
- At most 5 alarm phones per person; the oldest one goes.

## Routes
- `GET /alarm/connect` (signed in): "Connect this phone?" with one button. `POST /alarm/connect` makes the code and opens the app with it.
- `POST /app/pair`, `GET /app/duties`, `DELETE /app/phone`: used by the app with its key, no session, throttled.
- `GET /.well-known/assetlinks.json` (made from `ANDROID_CERT_SHA256`): proves that the app and the site belong together.

## Data changes
- New table `alarm_phones`: user, key (SHA-256 only), last seen, dates. No existing table changes.

## Security and privacy
- The app never sees the password. Its key can only read that member's next duties, nothing else, and is kept in the app's private storage, left out of backups.
- Signing out, another person signing in on that phone, or a new password removes the key. The phone then clears its alarms the next time it asks, at the latest right before ringing. Offline it may still ring once.
- The service and duty show on a locked screen. The member's name does not.

## The app
- Kotlin, in `android/` in this repo. Android 8 and later. App id `online.cogaudioministry.app` (can never change).
- Libraries from Google, downloaded by the Android build (need the owner's OK): Android Browser Helper, AndroidX Browser, WorkManager. Nothing is added to Composer or npm.
- Permissions: notifications (asked), exact alarms and full-screen alarm (allowed at install for alarm apps), start after restart, internet. No location, contacts or storage.
- The signing key is made and kept by the owner, with a backup, never in the repo. If it is lost, everyone must uninstall and install again.

## Giving it to members
- Free Google "limited distribution" account: up to 50 phones, no ID check, each phone approves by link or QR code. More than 50 phones: the full account, $25 once and an ID check.
- The Google check starts worldwide from January 2027 in stages. No date is published for the Philippines, so register the app before giving it out.
- Signed-in Android members find the install steps under Settings > "This phone". The app tells them when there is a newer version; they tap to install it.
- Not on Google Play for now.

## Out of scope
- iPhone alarm, Google Play, using the site offline, own alarm sounds, alarms for admins' events, admins seeing who turned it on.

## Slices
1. **Proof first:** a bare app that opens the site, keeps sign-in, receives a phone message and rings one test alarm. If one of these fails, stop and tell the owner before building more.
2. Server: `DutyAlarm`, table, routes, sign-out and password rules, tests.
3. App: connect, keep and refresh times, ring, Stop, Snooze, restart, offline. Unit tests for the time rules.
4. Screens: alarm screen, connect page, Settings part, install steps. English and Tagalog, light and dark.
5. Review, full tests, emulator run, release and install guide, brain.

## Proof results (slice 1, 2026-12-11)
Emulator: Android 16, Chrome, local copy of the site with demo data. Not a real phone, and not the live site.

| Check | Result |
|---|---|
| Site opens full screen, no address bar | Works, with Chrome's site check switched off for the local address |
| Still signed in after force-closing | Works |
| Phone message while the app is closed | Works, shown under "COG Audio" |
| Alarm on a locked, silent phone, full screen, Stop | Works, within about a second of its time |
| Alarm in airplane mode, app closed, screen off | Works. Android would not enter deepest sleep while an alarm was near |
| Stops by itself after 5 minutes | Works |
| A link on the site opens a screen of the app | Works, and passes the code |

Still open:
- **Tapping a message opened Chrome, not the app, when the app was closed.** Likely because the local address is http and not confirmed as ours. Must be checked on the live https site with `assetlinks.json`.
- Full screen without an address bar on the live site needs the same file and the release signing key.
- Battery saving of each phone brand can only be tested on real phones.
- WorkManager is approved but not added yet; slice 3 needs it.
- `lintDebug` reports one error for `localhost`; `lintRelease` is the check that must pass (0 errors, 8 warnings).

## Checks on real phones (owner)
- Locked and silent, airplane mode, after a restart, swapped duty stays quiet, overnight in battery saving. At least one Xiaomi, Oppo, vivo or Realme phone and one Samsung.

## Owner steps
- Put [[phone-push]] live first; the app needs it.
- Make the Google account, create and back up the signing key, register the app.
- Tell the number of Android phones (50 or fewer decides the account).
- Check the Tagalog words.

## As built: server (slice 2, 2026-12-12)
Built and reviewed on `feature/android-app`. Decisions: [[android-app-decisions]]. Not checked: real MySQL, a real phone, Tagalog pages by eye.

**Module:** `App\Services\DutyAlarm`, the only class that knows alarm phones.
- `isChallenge(mixed $challenge): bool`
- `startPairing(User $user, string $challenge, string $browser): string`: the one-time code. A code of this browser not used yet is replaced; its connected phone stays.
- `pair(string $code, string $verifier): string`: the key (64 characters), shown once.
- `duties(string $key): array`
- `turnOff(string $key): void`, `turnOffAll(User $user): void`
- `turnOffBrowser(string $browser): void`, `keepBrowserOnlyFor(User $user, string $browser): void`

**Storage:** table `alarm_phones` holds waiting phones (a code not used yet) and connected phones. Only SHA-256 hashes are stored: of the codes, the keys and the browser id. The challenge is kept as it is (it is already a hash).

**Browser cookie:** `cog_alarm` (`App\Support\AlarmBrowser`), a random id of the browser. It ties a code or phone to the browser that started it.

**Routes**
- `routes/app.php`: no session, cookies or CSRF, errors always JSON, key sent as `Authorization: Bearer`. `POST /app/pair`, `GET /app/duties`, `DELETE /app/phone`.
- Site pages, signed in: `GET /alarm/connect` and `POST /alarm/connect`.
- `GET /.well-known/assetlinks.json`: built from `ANDROID_CERT_SHA256`. 404 while it is empty.

**Contract for the app (slice 3):**
- Challenge: base64url SHA-256 of the verifier, without "=", 43 characters.
- Link: `intent://connect?code=…#Intent;scheme=cogaudio;package=online.cogaudioministry.app;end`
- The code lasts 2 minutes and works once.
- `POST /app/pair` with code and verifier gives `{"key"}`. Wrong, used or old code, or wrong verifier: 422.
- `GET /app/duties` gives `{"language", "duties": [{id, starts_at, arrive_at, service, duty, place}]}`. A swapped duty gets a new id.
- Unknown key: 401 `{"message":"This phone is not connected."}`.
- Too many requests: 429 with `Retry-After`.

**Limits:** connect 10 per minute per person; pair 60 per minute per IP; duties 20 per minute per key and 600 per minute per IP.

**Connecting on the site:** two taps. "Connect this phone", then "Open COG Audio".

## Sources (read 2026-12-11)
- developer.android.com: limited distribution, schedule alarms. source.android.com: full-screen intent limits. The emulator cannot prove how each phone brand saves battery.
