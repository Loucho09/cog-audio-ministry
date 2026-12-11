# COG Audio, Android app

Opens the site in the phone's Chrome without an address bar, and rings the duty alarm. Plan and results: `brain/Features/android-app.md`.

This is the proof (slice 1). The alarm can only be set from a test screen in debug builds.

## Build
Needs Android Studio's JDK 21 and SDK platform 36. In PowerShell, from this folder:

    $env:JAVA_HOME = 'C:\Program Files\Android\Android Studio\jbr'
    $env:ANDROID_HOME = "$env:LOCALAPPDATA\Android\Sdk"
    .\gradlew.bat assembleDebug
    .\gradlew.bat lintRelease

- Use `lintRelease`, not `lintDebug`: the debug build points to `localhost`, which lint does not accept as a web address.
- Debug opens `http://localhost:8000`. With a phone or emulator: `adb reverse tcp:8000 tcp:8000`.
- Hold the app icon and tap "Test alarm" to ring one.
- The release build is unsigned. The owner makes and keeps the signing key, never in this repo.
