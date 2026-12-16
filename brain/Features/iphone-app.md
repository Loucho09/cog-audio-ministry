# Phone app step 3: iPhone app (install link, like the Android APK)
Status: in progress: slices 1-3 built on `feature/iphone-app` (2026-12-12); slice 3 not compiled yet (waits for a GitHub Mac run)
Phase: 7 (post-launch feature)
Goal: iPhone members install a COG Audio app from one link, without the App Store, the same way Android members install the APK. It opens the site and rings like an alarm before their duty.
Users: member (admins can use it too)
Related: [[android-app]], [[phone-push]], [[android-developer-verification]]

## Approaches
1. **Ad Hoc install link (picked by the owner, 2026-12-12).** Paid Apple Developer account ($99 a year). Each iPhone is registered first (up to 100 iPhones a year), then one link installs the app. No App Store, no Apple review.
2. TestFlight: up to 10,000 people, but builds expire after 90 days and Apple reviews them; an app that is mostly the website may be refused.
3. Home screen web app only (free): push works on iOS 16.4+, but no loud alarm and not an "installed app".
Sideloading a file like an APK is not possible on iPhone outside the EU.

## What members see
- Website full screen inside the app (opens on login, like Android), sign-in kept.
- Alarm screen like Android: on/off, ring 2 h / 1 h / 30 min early, next alarm, test button.
- The alarm uses Apple's AlarmKit (iOS 26 and later): it rings on silent and shows on the lock screen with Stop and Snooze. On older iPhones the alarm part is hidden and the app says to update iOS.

## Rules
Same alarm rules as [[android-app]] (accepted duties only, 30 days kept on the phone, same-start duties ring once, rings offline). Differences come from iOS:
- iOS does not run apps every few hours on request. Times refresh when the app opens and when iOS allows a background refresh; members should open the app now and then. A duty given after the last refresh has no alarm (bell and email still come).
- The check "is the duty still there?" right before ringing is not possible on iPhone: a removed duty rings until the app next refreshes.

## Server
- Reuse `App\Services\DutyAlarm` and `/app/pair`, `/app/duties`, `DELETE /app/phone` unchanged.
- `/alarm/connect` hands the code to the iPhone app as well (a `cogaudio://` link the app catches); today it only builds the Android link (`AndroidApp::connectUrl`).
- `/.well-known/apple-app-site-association` only if needed for links; not planned.
- New config: `IOS_MANIFEST_URL` (https address of the app's `manifest.plist`; the site builds the `itms-services://` install link from it), `IOS_VERSION`. Settings > "This phone" shows "Download the app" on iPhones when it is set.

## The app
- Swift + SwiftUI, in `ios/` in this repo. iOS 17 and later for the website; alarm needs iOS 26. App id `online.cogaudioministry.app`.
- Website in a WKWebView (iPhone has no TWA). No outside libraries.
- Built on a Mac. Owner has none: build on a GitHub Actions macOS runner (free for this public repo). Needs the owner's OK for a new workflow file.
- Signing certificate and Ad Hoc profile come from the owner's Apple account, stored only as GitHub Actions secrets, never in the repo or chat.
- Install link: an `itms-services://` link on the site pointing to a small `manifest.plist` over https; the `.ipa` file is on a GitHub release, like the APK.

## Out of scope (v1)
- Phone messages (push) inside the iPhone app. Web push does not work inside an app's web view; native push needs Apple's push service on the server (an extra package). iPhone members keep push through the home screen web app for now. v2 if wanted.
- App Store, TestFlight, iPad layout, own alarm sounds.

## Slices
1. **Proof first** (CI build for the simulator, no Apple account needed): app opens the live site, keeps sign-in, one test alarm with AlarmKit. If AlarmKit cannot ring on silent, stop and tell the owner.
2. Server: iPhone connect link, `IOS_INSTALL_URL`/`IOS_VERSION`, install steps for iPhone in Settings and a public `/app` page, tests.
3. App: connect, keep and refresh alarm times, alarm screen, Stop, Snooze. Unit tests for the time rules.
4. Signed Ad Hoc build in CI with the owner's secrets, `.ipa` + `manifest.plist` on a release, install guide `ios/RELEASE.md`.
5. Review, full tests, brain. Then the owner's real-iPhone test.

## Owner steps
- Join the Apple Developer Program ($99 a year, Apple ID with two-factor, ID check). Individual is enough; an organization needs a D-U-N-S number.
- Collect each member's iPhone device ID (UDID) and add it in the Apple account (up to 100 a year). Each new iPhone means a new build.
- Make the signing certificate and Ad Hoc profile (I will guide), add them as GitHub secrets yourself.
- Renew yearly: if the account lapses, the app stops opening.
- Tell how many iPhone members there are.

## As built: proof (slice 1, 2026-12-12)
- App in `ios/`: SwiftUI, WKWebView opening https://cogaudioministry.online/login. Cookies kept. Our https host stays inside the app; other links open outside. User agent adds `COGAudioApp-iOS/1` (for slice 2).
- "Test alarm in 20 seconds" button, shown only when the app starts with `-proof`. Uses AlarmKit (iOS 26+).
- UI tests on a simulator take screenshots: login page, permission, alarm set, alarm ringing.
- `.github/workflows/ios.yml` builds on GitHub's `macos-26` runner. It makes the Xcode project with XcodeGen from `ios/project.yml`. No signing, no secrets. Screenshots are in the run's "iphone-proof" download. See [[iphone-build-on-github-mac]].
- Not proven yet: anything at all, until the owner pushes the branch and the run passes.
- "Rings on silent" is not checked here. A simulator has no silent switch. Owner checks it on a real iPhone after the Apple account (slice 4).

## Proof results (slice 1, GitHub Mac run 48932600116, 2026-12-12)
Xcode 26.6, iPhone simulator with the newest iOS. Both UI tests passed. Not a real iPhone.

| Check | Result |
|---|---|
| App builds with XcodeGen on `macos-26`, no signing | Works (6.5 minutes) |
| Live site opens on the login page inside the app | Works |
| Apple asks "Allow COG Audio to schedule alarms and timers?" with our reason text | Works |
| AlarmKit alarm set for 20 seconds later | Works |
| The alarm went off: "COG Audio, Duty alarm test" banner with a stop button | Works. No widget extension needed for a plain alarm. It showed a little later than the 30-second screenshot, in the next test's first picture. |

Still open:
- Ringing on silent and on a locked screen: real iPhone only (slice 4).
- The login page shows its "← Home" button in the iPhone app: the site does not know it is in the app yet. Slice 2 uses the `COGAudioApp-iOS` user agent for that.
- The GitHub actions use Node 20 (warning only); move to newer versions later.

## As built: server and /app page (slice 2, 2026-12-12)
- `App\Support\IphoneApp`:
  - `isApp(Request)`: user agent contains `COGAudioApp-iOS/`.
  - `connectUrl(code)`: `cogaudio://connect?code=` + code.
  - `alarmUrl()`: `cogaudio://alarm`.
  - `installUrl()`: `itms-services` link, or null. Only https `.plist` counts.
  - `latestVersion()`: `IOS_VERSION`; 0 without an install URL.
- Config: `ministry.iphone`.
- In-app detection (`partials/app-shell-detect`) also counts the iPhone app: login Home is hidden, and guests on `/` go to login there.
- `POST /alarm/connect`: the iPhone app gets the `cogaudio://connect` link; every other browser still gets the Android link. Pairing unchanged.
- `/app/duties` adds `latest_ios_version`.
- Settings duty-alarm card:
  - Inside the iPhone app: "Open the alarm" (admins too, since they can connect a phone).
  - iPhone Safari, members only (not admins): "Download the app", only when the manifest is set.
- New public page `GET /app` (`app.get`, throttled, in the sitemap, indexable). Guest layouts got an `indexable` prop (default noindex).
  - Android: download + 3 steps, or "coming soon".
  - iPhone: install button (only registered iPhones; open in Safari). Without a manifest: free Add to Home Screen steps.
  - Computers: both, plus the address.
  - Inside an app: "You already have the app".
  - iPads count as computers.
- Login page: "Get the app" link to `/app`, hidden inside the apps. English only (no `lang/tl/auth.php`).
- Tagalog strings marked TODO owner check.
- Not checked: real iPhone, a real itms-services install, pages by eye on a phone.

## As built: the app's duty alarm (slice 3, 2026-12-12)
Code in `ios/COGAudio/Duty/`:
- `DutyAlarm`: the only thing screens call. `turnOn()` gives the connect page, `connect(code:)`, `refresh()`, `setEarly`, `turnOff()`, `test()`, `state`.
- `Site`: the only class that talks to `/app/pair`, `/app/duties` and `DELETE /app/phone`. JSON, 15 s timeout, no cookies, no redirects.
- `PhoneStore`: the key is in the Keychain, this device only. A fresh install forgets an old key. Settings and alarm ids are in UserDefaults.
- `AlarmTimes`: time rules, Foundation only, unit tested.
- `Pairing`: PKCE secret (32 random bytes; challenge = base64url SHA-256), checked against the RFC 7636 example.
- `PhoneAlarm`: AlarmKit.

Connect:
- Alarm screen "Turn on" opens `/alarm/connect?challenge=` in the web view.
- The web view catches `cogaudio://connect?code=` only from our own main page (not from embeds or new windows).
- If saving the key fails, the screen shows "failed".

Refresh:
- Runs when the app opens or comes back, and on iOS background refresh (`online.cogaudioministry.app.refresh`, not before 4 hours; iOS decides).
- The site saying "This phone is not connected." (401) clears the key and the alarms.

Sign-out:
- Sign-out on the site (POST `/logout` in the web view) turns the alarm off on the phone.
- The site also removes the key itself, so any other way of signing out is caught at the next refresh.

Screens and text:
- The alarm screen opens from Settings > "Open the alarm" (`cogaudio://alarm`).
- No floating button over the site (it would cover the site's bottom buttons).
- Lock screen title: service and duty, no name.
- English and Tagalog (`fil.lproj`, TODO owner check). Language follows the phone.

Left out:
- Snooze (only Stop).
- Registered `cogaudio://` URL type (only links inside the app's web view work).
- Time zone note.

Not checked:
- Compiling (next GitHub run).
- Connecting on the simulator (unsigned app; Keychain may refuse).
- Real iPhone.

Leftover:
- `ios/COGAudio/AlarmProof.swift` is an empty leftover. Owner may delete it (agent delete blocked).

## Slice 3 build results (GitHub Mac run 48942409840, 2026-12-12)
Compiled on the first try (Xcode 26.6). 13 unit tests (time rules, connect secret) and 2 UI tests passed on a simulator.
- Alarm screen shows "The alarm is off", "Turn on the alarm", Ring this early (2 hours / 1 hour / 30 minutes) and "Test the alarm".
- "Test the alarm" rang: "COG Audio, Test alarm" banner with a stop button.
- The login test passed (email field found); its screenshot was taken while the page was still blank behind the earlier test alarm.
- Not checked: connecting (needs a signed app), real iPhone, silent mode, Tagalog by eye.

## As built: signed build (slice 4, 2026-12-16)
- `.github/workflows/ios-adhoc.yml`: started by hand (workflow_dispatch) with build number, version name and the future `.ipa` address. Loads the owner's certificate and Ad Hoc profile from 4 secrets into a throwaway keychain, archives with manual signing, exports `release-testing` (Ad Hoc), writes `manifest.plist`, uploads both as a 7-day run download. Publishes nothing.
- App icon added (`Assets.xcassets/AppIcon`, 1024 px, from the Android icon art).
- Owner guide: `ios/RELEASE.md` (Windows only, no Mac: CSR with openssl, UDIDs with iTunes).
- Not run yet: needs the Apple account and secrets. Whether iPhones install from GitHub release links is not checked.
