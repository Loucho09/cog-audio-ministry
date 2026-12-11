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
