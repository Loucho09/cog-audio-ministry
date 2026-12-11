# Android app decisions
Date: 2026-12-12
Status: accepted. Approach chosen by the owner 2026-12-11. Server built on `feature/android-app` (see [[android-app]]).
Related: [[android-app]], [[phone-push]], [[phone-push-decisions]]

## One app: website plus alarm
- Owner picked the website and the alarm in one app (2026-12-11), see [[android-app]].
- Why: members get one icon. Sign-in and phone messages use what Chrome already has. No extra service (no Firebase).

## A waiting code is a table row
- A waiting phone and its code are rows in `alarm_phones`, not a session or cache.
- So signing out or setting a new password also deletes an unused code. The connected phone's key is removed the same way.

## Alarm and phone messages are independent
- Each has its own switch and its own records.
- Turning one on or off does not change the other.

## Confirmed email first
- A member with an unconfirmed email must confirm it before a phone can connect.

## Known and accepted: password re-hash
- Laravel re-hashes a password at sign-in when its hashing settings change. Here that counts as a new password, so it disconnects alarm phones.
- Same as phone messages. Accepted. The member connects the phone again.

## Alarm rules (slice 3, 2026-12-12)
- Missed alarm (phone off, or clock wrong): rings as soon as possible while the duty has not started. A duty the phone learned of too late does not ring at once.
- Duty times are readable before the first unlock, so a phone restarted at night still rings. The key is not readable before unlock.
- Duty moved later: quiet now. Moved closer: rings now.
- Snooze with less than 10 minutes before the start: rings at the start instead.
- Services are shown in Philippine time. The next alarm is shown in the phone's time.
- Turning off while offline forgets the key on the phone. The row on the site stays until that browser signs out or connects again.
- Libraries (approved with the plan): WorkManager 2.11.2 (background refresh); JUnit 4.13.2 (tests only).

## Screens (slice 4, 2026-12-12)
- Install steps stay hidden until the owner sets `ANDROID_DOWNLOAD_URL`. Nothing shows on the live site before the signed file is online.
- The download link must be https. A bad or empty value hides the link.
- No Google Play for now. When "Open the alarm" fails, Chrome returns to Settings and the card says the app is not on this phone.
- Admins see the card only when they are connected to the app. Admins never see the install steps.
- The app is given out as a file from the site's settings, not Google Play (as planned). The site tells members when a newer version exists (`latest_version`, from `ANDROID_VERSION`).

## Release (slice 5, 2026-12-12)
- Signing key: the owner's. Made once and kept outside the repo: never in git, on the server or Laravel Cloud, never in email or chat. Keep two backups in different places. If it is lost, every member uninstalls, installs the new app and connects the alarm again, and `ANDROID_CERT_SHA256` changes.
- Download place, recommended: the Laravel Cloud photo bucket (public, https, survives deploys, no deploy per release). Paid by usage (about 4 MB per download). Other options are in `android/RELEASE.md`: the site's `public` folder (file kept in git forever) or a GitHub release (needs a public repo).
- Kept on purpose: a member who loses the member role still gets alarms for duties already accepted, the same as email reminders.
