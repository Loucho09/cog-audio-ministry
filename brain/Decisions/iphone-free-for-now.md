# iPhone: free home screen app for now
Date: 2026-12-12. Decided by the owner.

**Decision:** stay on the Android app (APK, alarm on silent). iPhone members use the free way: open `/app` in Safari, Share, "Add to Home Screen", open COG Audio and log in. No Apple Developer account for now.

**Why:** the iPhone install link (Ad Hoc) needs the Apple Developer Program, $99 a year with an ID check, plus each iPhone registered. The owner does not have it yet.

**What iPhone members get:** the site like an app (opens on login), push messages on iOS 16.4+ ([[phone-push]]). Not the loud alarm on silent.

**What stays ready:** the native iPhone app (slices 1-3 in `ios/`, builds on GitHub's Mac) and the site parts (`IphoneApp`, `/app` install button) wait in the code. With `IOS_MANIFEST_URL` empty, the site shows only the free steps. To restart: join the Apple program, then slice 4 in [[iphone-app]].

Related: [[iphone-app]], [[android-app]], [[iphone-build-on-github-mac]]
