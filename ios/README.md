# COG Audio, iPhone app

Opens the site full screen and (from iOS 26) rings the duty alarm with Apple's AlarmKit. Plan and rules: `brain/Features/iphone-app.md`.

## Status
Slice 3: the duty alarm. Connect on the site, keep and refresh the duty times, one alarm per ring, alarm screen, unit tests.
Not yet: signed build for real iPhones (slice 4).

## How the duty alarm works
- Open it from the site: Settings > Duty alarm > "Open the alarm" (`cogaudio://alarm`).
- "Turn on the alarm": the app makes a secret (verifier, kept in memory only) and opens `/alarm/connect?challenge=` (SHA-256 of the secret, base64url) in the web view. The member says yes; the site hands back `cogaudio://connect?code=`, which the web view catches. The app trades code + secret for its own key (`POST /app/pair`) and gets the duties (`GET /app/duties`, `Authorization: Bearer <key>`).
- One AlarmKit alarm per ring: 2 hours (or 1 hour, 30 minutes) before each accepted duty in the next 30 days. Duties with the same start ring once. Lock screen title: service and duty, never a name.
- Refresh: when the app opens or comes back, and when iOS allows a background refresh (`online.cogaudioministry.app.refresh`, not before 4 hours). iOS decides when; members should open the app now and then.
- The site says "This phone is not connected." (401): the app forgets the key, cancels its alarms and says to turn the alarm on again.
- Turning off, or signing out on the site: `DELETE /app/phone`, alarms cancelled.
- Below iOS 26 the alarm screen only says to update iOS; the site still works.
- No Snooze yet: only Stop. AlarmKit can snooze with a countdown button, but that needs more AlarmKit calls than the proof checked; next step after a real-iPhone test.
- A duty removed after the last refresh still rings until the app refreshes again (iPhone cannot ask the site right before ringing).

## Build
There is no Mac here. GitHub's Mac builds it: `.github/workflows/ios.yml` runs on every push that touches `ios/`.
- `project.yml` is an XcodeGen file; the workflow turns it into `COGAudio.xcodeproj` (not kept in git).
- The scheme runs the unit tests (`COGAudioTests`) and the UI tests (`COGAudioUITests`) on a simulator.
- Results: the run's "iphone-proof" download has the screenshots (login page, alarm screen, alarm permission, alarm set, alarm ringing).

## Where things are
- `COGAudio/COGAudioApp.swift`: app start, catching `cogaudio://` links, refresh on open and in the background.
- `COGAudio/SiteView.swift`: the website in a web view. Our pages stay inside; `cogaudio://` links go to the app; other links open outside.
- `COGAudio/AlarmScreen.swift`: the alarm screen.
- `COGAudio/Duty/DutyAlarm.swift`: the only thing screens call (`turnOn`, `connect(code:)`, `refresh`, `setEarly`, `turnOff`, `test`, `state`).
- `COGAudio/Duty/Site.swift`: the only class that talks to the site's app routes.
- `COGAudio/Duty/PhoneStore.swift`: key in the Keychain (this device only), settings and alarm ids in UserDefaults.
- `COGAudio/Duty/AlarmTimes.swift`: the time rules, Foundation only.
- `COGAudio/Duty/Pairing.swift`: the connect secret and `cogaudio://` links.
- `COGAudio/Duty/PhoneAlarm.swift`: AlarmKit.
- `COGAudio/Music/MusicPicker.swift`: "From my Music" on the mixer page: the `cogMusic` message handler, the music list, the .m4a copy and the `cogsong://` addresses. Rules (Foundation only, unit-tested) in `COGAudio/Music/MusicPick.swift` (`brain/Features/mixer-song-sources.md`).
- `COGAudio/en.lproj`, `COGAudio/fil.lproj`: English and Tagalog words (Tagalog: TODO owner check).
- `COGAudio/AlarmProof.swift`: empty, left from slice 1; can be deleted.
- `COGAudioTests/`: unit tests of the time rules, the connect secret, the arrival answers and the music pick rules.
- `COGAudioUITests/`: site opens on login; the alarm screen sets a test alarm.
