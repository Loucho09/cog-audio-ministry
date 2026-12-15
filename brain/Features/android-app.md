# Phone app step 2: Android app with a loud duty alarm
Status: all five slices built 2026-12-12; code ready for a real-phone test; owner steps pending (see [[#As built: final review and release (slice 5, 2026-12-12)]]). Approved 2026-12-11; branch `feature/android-app`.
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
- Owner chose the free account on 2026-12-12: [[android-developer-verification]].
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

## As built: alarm (slice 3, 2026-12-12)
Built, reviewed and tried on an Android 16 emulator. Decisions: [[android-app-decisions]]. Tagalog words: [[tagalog-strings]].

**Modules (app, `online.cogaudioministry.app`)**
- `DutyAlarm`: the only class that screens, receivers and the background job call.
- `AlarmTimes`: all time rules. Plain Kotlin, unit tested.
- `Site`: talks to the site.
- `PhoneAlarm`: sets alarms. One alarm at a time; the next is set when one goes off.
- `PhoneStore`: keeps the key and the duties on the phone.
- `RingingService`: rings.
- 26 unit tests. Release build and lint: 0 errors.

**Behaviour**
- Before ringing it asks the site for up to 5 seconds. No answer = rings.
- Refreshes at app open, after restart, after app update, after a clock change, and about every 4 hours.
- Only the site's own 401 message "This phone is not connected." clears the phone. Do not change that text in `App\Exceptions\UnknownAlarmPhone`; the app relies on it.
- Debug builds have "Ring in 15 seconds" (hold the app icon).

**Proven on the emulator (not a real phone)**
- Connect; locked and silent; declined or swapped duty stays quiet online and rings offline.
- Slow or busy site rings; snooze; stop; 5 minute limit.
- Restart before first unlock; phone off at ring time rings when it is back on; clock jump.
- Stray 401 rings and stays connected; opening the app while ringing shows Stop.
- Disconnect; turn off; Tagalog; dark mode; large letters.

**Not proven**
- Real phones, especially battery saving on Xiaomi, Oppo, vivo and Realme.
- Android below 16.
- Live https site.
- TalkBack by ear.
- The 4-hour refresh itself.
- Deep sleep overnight.

**For slice 4**
- Link on the site: `intent://alarm#Intent;scheme=cogaudio;package=online.cogaudioministry.app;end`.
- The used "One more step" page stays open behind the alarm screen.
- A name ending in "Jr." shows two dots on the connect page.
- Ringing text is long when the branch has a full address.
- Two duties at one start repeat the service name.
- Idea: warn when alarm volume is zero.
- On Android 12 with alarms switched off, the app only tells the member on its alarm screen.

## As built: screens (slice 4, 2026-12-12)
Built and reviewed on `feature/android-app`. Decisions: [[android-app-decisions]]. Tagalog words: [[tagalog-strings]].

**Site: Settings card** (`x-duty-alarm`, `App\View\Components\DutyAlarm`), right under "This phone".
- A browser with a connected app always sees it: "On for this phone", "Open the alarm", and "Download the newest app" when a download address is set.
- Install steps (4 steps, "Download the app", "I already have the app") show only on Android phones (`resources/js/android-app.js`; also Chrome "Desktop site" mode), only for members who are not admins, and only when `ANDROID_DOWNLOAD_URL` is a valid https address.
- Nothing shows on the live site until the download address is set.
- "Open the alarm" without the app: Chrome comes back to `/settings?app=missing#duty-alarm`, and the card says the app is not on this phone (no Google Play).

**Site: "One more step" page**
- After the app opened and the member comes back, the page goes on to home by itself. If the app did not open, it stays.
- Pressing Back twice shows the old connect page; tapping Connect there is harmless.

**New env** (set both only after the signed file is online, see DEPLOY.md "Android app")
- `ANDROID_DOWNLOAD_URL`: https only.
- `ANDROID_VERSION`: the app's versionCode.
- `/app/duties` also gives `latest_version` (0 unless both are valid). The app shows "There is a newer version" and a button to the site's Settings.
- `GET /app/version` (public, no key, `throttle:app-version` 300/min per IP) gives `{version, name, download_url}`, version 0 unless both are valid. From 0.4 on, the app asks it on opening: when its own versionCode is lower, it shows "Update needed" (screen/UpdateActivity) instead of the site, with a button to `download_url`. The duty alarm still rings meanwhile. Lowering `ANDROID_VERSION` takes the screen away on the next check.

**App**
- Ringing screen: time big, service, duties, "Arrive by", then the place in at most 2 lines. Duties at the same start and service are shown once. Stop is always on screen.
- Alarm screen matches the site's Settings look (1px line cards, pills).
- Warning when the alarm sound is off (volume or Do Not Disturb), with a button to sound settings.
- App version 0.3 (versionCode 3).

**Tests:** site DutyAlarm tests 105; JS tests 5 (Node, also run from Pest); app unit tests 31.

**Not proven**
- Real https download and install; live site; real phones; Android below 16; TalkBack by ear.
- Open: whether the app's own browser tab shares the connected cookie. If it does not, a connected member who taps "Get the new version" sees the normal "Download the app" button, which still works.

## As built: final review and release (slice 5, 2026-12-12)
Built on `feature/android-app`. Decisions: [[android-app-decisions]]. Owner guide: `android/RELEASE.md`. Site settings: `DEPLOY.md` "Android app".

**Final review (whole feature)**
- Nothing that must be fixed. Verdict: ready for a real-phone test.

**Fixed after the review**
- A link from another app with a junk code no longer spoils a waiting connection. The app keeps its secret until the site accepts a code; one try at a time.
- Proven on the emulator from a fresh install: junk link, then the real connect, then a real ring, locked, stopped with Stop.

**Release signing**
- `android/app/build.gradle.kts` reads the key from outside the repo: `keystore.properties` (path in `COG_KEYSTORE_PROPERTIES`) or `COG_KEYSTORE_*` environment variables.
- Without the key the release build is unsigned and says so. A half-made setup stops the release build.
- `printVersion` task gives the versionCode for the site.
- Checked with a throwaway key: the signed APK verifies. The release APK is not debuggable, has no cleartext traffic, no debug-only screen and no localhost.

**Owner guide and site**
- `android/RELEASE.md`: key and backups, fingerprint, Google verification, each release, where to put the file (Laravel Cloud photo bucket recommended), first real-phone checklist per brand, updating and rollback.
- `DEPLOY.md` "Android app": now also warns to set `TRUSTED_PROXIES` before members connect.

**Owner steps, in order**
1. Push and merge the branches.
2. Migrate (`php artisan migrate --force`).
3. Set `TRUSTED_PROXIES`.
4. Make the signing key and two backups.
5. Set `ANDROID_CERT_SHA256` and check `/.well-known/assetlinks.json`.
6. Count the Android phones and choose the Google account (50 or fewer: free limited distribution).
7. Build the signed APK and put it online over https.
8. Test on real phones with the checklist in `android/RELEASE.md`.
9. Set `ANDROID_DOWNLOAD_URL`, then `ANDROID_VERSION` last.
10. Check the Tagalog texts (see [[tagalog-strings]]).

**Still not proven**
- Real phones and the brands' battery saving; Android below 16; the live https site; TalkBack by ear; overnight deep sleep; the 4-hour refresh itself; a real https download.

## As built: app starts on login (2026-12-12)
Owner approved. Branch `feature/app-login-start`. Verification choice: [[android-developer-verification]].

**What:** inside the Android app (TWA `online.cogaudioministry.app`) and an installed PWA, the public homepage never shows.
- The app starts on `/login` (already true). After login members go to their dashboard (server redirect, already true).
- New: a guest landing on `/` in the app (logo tap, Back, after logout) is sent to `/login` by a small inline script in the homepage `<head>`.
- Partial: `resources/views/partials/app-shell-detect.blade.php`. Included in `components/immersive/layout.blade.php` with redirect, and in `layouts/guest-immersive.blade.php` without redirect (login, forgot, reset only mark the app tab).
- App detection: display-mode standalone (not fullscreen: F11 in a normal browser would match), or referrer `android-app://`. Remembered in sessionStorage `cog-in-app` (per tab, never leaks to the phone's normal Chrome).
- Inside the app, `<html>` gets the class `in-app`; anything marked `data-app-hide` is hidden. Used for the "Home" button at the top of the login pages (2026-12-12, owner request). The website keeps it.
- The login page "Apply" link goes to `/join` (not `/#join`), so it works inside the app too (2026-12-12).
- No redirect for signed-in users, or during the admin "View site" preview, so admins can still preview the homepage in the app.
- Normal browsers unchanged. No new APK; ships with the next web deploy.
- Tests: `tests/Feature/AppShellHomeRedirectTest.php`.

**Not yet checked on a real phone.** Owner test: open the app signed out, tap the logo, expect login.

## Sources (read 2026-12-11)
- developer.android.com: limited distribution, schedule alarms. source.android.com: full-screen intent limits. The emulator cannot prove how each phone brand saves battery.

## As built: admin version control (2026-12-15)

- Super admins set each app's latest build, minimum build, download link, message and a "force update" switch at Admin > Setup > App versions (table `app_versions`, one row per platform).
- `GET /api/app/version-check?platform=android|ios&version=N` answers `force`, `optional` or `up_to_date` (`App\Support\AppUpdate`). No row yet: Android keeps the env values with minimum = latest; iPhone has no forced update.
- The site shows the prompt in both apps when a page opens and when the app comes back to the front: a full cover for `force`, a dialog with Update now / Later (snoozed a day) for `optional`. Android passes its build as `cog_app_version` on launch; iPhone sends it in its user agent.
- The Android app still blocks at launch on `force` (UpdateActivity). `/app/version` stays for older builds and returns the minimum.
- Changing the minimum needs no new app release.
