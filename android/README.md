# COG Audio, Android app

Opens the site in the phone's Chrome without an address bar, and rings the duty alarm. Plan, rules and the contract with the site: `brain/Features/android-app.md`.

## Where things are
`app/src/main/kotlin/online/cogaudioministry/app/`
- `duty/DutyAlarm`: the duty alarm of this phone. Screens, receivers and the background job only call this.
- `duty/AlarmTimes`: decides when it rings. No Android code, tested in `app/src/test`.
- `duty/Site`: the only class that talks to the site. `duty/PhoneStore`: what the phone remembers. `duty/PhoneAlarm`: sets the alarm.
- `alarm/`: what happens when the alarm goes off: ask the site, ring, Stop, Snooze.
- `screen/`: the app icon (site), links into the app, the alarm screen.
- "Share to COG Audio" for songs (mixer simulator): the `SEND` intent-filter and share target on `SiteActivity` in `AndroidManifest.xml`; the share JSON is made in `app/build.gradle.kts` (`site()`). The site's service worker keeps the song (`brain/Features/mixer-song-sources.md`).
- Texts: `res/values` (English) and `res/values-fil` (Tagalog; Android treats "fil" and "tl" as the same).

## Build
Needs Android Studio's JDK 21 and SDK platform 36. In PowerShell, from this folder:

    $env:JAVA_HOME = 'C:\Program Files\Android\Android Studio\jbr'
    $env:ANDROID_HOME = "$env:LOCALAPPDATA\Android\Sdk"
    .\gradlew.bat testDebugUnitTest assembleDebug
    .\gradlew.bat lintRelease

- Use `lintRelease`, not `lintDebug`: the debug build points to `localhost`, which lint does not accept as a web address.
- Debug opens `http://localhost:8000`. With a phone or emulator: `adb reverse tcp:8000 tcp:8000`.
- The release build is signed only when a key is set up outside this repo; otherwise it is unsigned and says so. Key, signed build, giving it out, real-phone tests: [RELEASE.md](RELEASE.md).
- `.\gradlew.bat -q printVersion` prints the versionCode (for `ANDROID_VERSION` on the site).

## Try it
- Hold the app icon and tap "Duty alarm", or open `cogaudio://alarm`. Turn it on and follow the site.
- "Test the alarm" rings in 10 seconds without asking the site.
- Debug builds only: hold the app icon and tap "Ring in 15 seconds". It rings for the next duty, all the way as the real alarm: it asks the site first.
