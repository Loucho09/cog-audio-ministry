# COG Audio, iPhone app

Opens the site full screen and (from iOS 26) rings the duty alarm with Apple's AlarmKit. Plan and rules: `brain/Features/iphone-app.md`.

## Status
Slice 1, proof only: the site on the login page, and a test alarm button shown when the app starts with `-proof`.

## Build
There is no Mac here. GitHub's Mac builds it: `.github/workflows/ios.yml` runs on every push that touches `ios/`.
- `project.yml` is an XcodeGen file; the workflow turns it into `COGAudio.xcodeproj` (not kept in git).
- Results: the run's "iphone-proof" download has the screenshots (login page, alarm permission, alarm set, alarm ringing).

## Where things are
- `COGAudio/COGAudioApp.swift`: app start, site address.
- `COGAudio/SiteView.swift`: the website in a web view. Our pages stay inside; other links open outside.
- `COGAudio/AlarmProof.swift`: the one test alarm (slice 1 only).
- `COGAudioUITests/`: the proof tests run on the simulator.
