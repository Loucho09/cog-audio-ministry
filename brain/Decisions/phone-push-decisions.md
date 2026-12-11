# Phone messages: decisions
Date: 2026-12-11
Status: accepted (step 1 built; step 2 planned)
Related: [[phone-push]], [[live-notifications]], [[regular-volunteers]], [[tagalog-strings]]

## Owner decision
- Build web first, then an Android app with a loud alarm 2 hours before a duty.
- Step 1 (web, Android and iPhone): [[phone-push]].
- Step 2 (Android app): [[android-app]]. Owner picked "website + alarm in one app" on 2026-12-11 (most members use Android).

## Package approved
- `laravel-notification-channels/webpush` 13.* (MIT).
- Why: encrypting push messages ourselves is risky. The package also stores phones and handles sending and cleanup of dead phones.
- Quirk: version 13.0.1 ignores its own `client_options`. `AppServiceProvider::bindPushClient` builds the client instead (10 s timeout, no redirects).

## How it is wired
- Push follows the bell through one listener (`QueuePhonePush`) on Laravel's database notification event. No notification class changed, so new kinds of bell messages get push by themselves.
- Sending runs in a queued job (`SendPhonePush`, one try). A push problem never stops the bell or the email.
- One switch per phone. It does not change the email choices.
- Only allowed push services are accepted (`PushAddress`).
- Which phone a browser is = encrypted httpOnly cookie `cog_phone` (`ThisPhone`).

## Step 2 facts (Android app, for later)
- Google developer account:
  - A free limited account covers up to 50 devices without an ID check.
  - Otherwise a one-time $25 fee and an ID check.
  - Google's identity checks start worldwide from January 2027, country by country.
- Owner must give the number of Android members still needed before step 2 is sized.
