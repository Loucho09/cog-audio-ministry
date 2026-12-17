# /app/* phone routes skip the "secure your account" gate
Date: 2026-12-17
Status: accepted
Related: [[android-app]], [[android-app-decisions]], [[recovery-email]]

## Context
QA L18: the app's routes in `routes/app.php` are loaded outside the `web` group, so `EnsurePasswordChanged` (the "secure your account" gate) does not run on them. The phone proves who it is with its own Bearer key (`DutyAlarm::userOf`), not a session.

## Decision
Do not add the gate to `/app/*`. Keep it on the website pages that hand out a pairing code.

## Why
- A phone can only be paired with a code made on `/alarm/connect`. That is a web route (`auth`, `verified`), and the web group runs `EnsurePasswordChanged`, so a member with a step due is sent to `security.setup` and gets no code. `DutyAlarm::startPairing` has no other caller.
- Any password change, including an admin's temporary password, removes every paired phone: `User::booted` calls `DutyAlarm::turnOffAll` when `password` changes. A temporary password therefore never leaves a working phone key behind.
- The `/app` endpoints only return the member's own duties and arrival areas, post an arrival, report the app version, or unpair the phone. Nothing there changes the account.
- Adding the gate would answer 403 to already-paired phones of members whose only due step is a missing recovery email, and silently stop their duty alarms.

## Consequences
- A member who must still add a recovery email keeps a working duty alarm on a phone paired earlier.
- The phone removal on a password change is wrapped in `rescue()`: if that delete fails, the error is reported and the phone stays paired until it is unpaired.
- Tests: `tests/Feature/AppRoutesPasswordGateTest.php`.

Date: 2026-12-17
Link: [[android-app]]
