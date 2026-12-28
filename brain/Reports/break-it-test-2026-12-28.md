# "19 ways to break it" test (2026-12-28)

The owner shared a video with 19 ways to break an app built with AI. We tried all 19 on a local copy (MySQL 8, demo data, phone-size Chromium). The live site was not touched. 13 passed, 5 found a problem, 1 passed in part, and one more problem turned up on the way. No data was lost or saved twice.

## Fixed (branch `claude/zen-franklin-y7e2yi`)
- **Admin menu cut off on laptops:** between about 1080 and 1320px the profile button left the screen. Below 1366px, Facebook links, Announcements and Reports are now under More (`resources/css/admin-menu.css`).
- **Blocked camera on /scan (#12):** it said "no camera found". The qr-scanner package hides the reason, so the page now asks the browser for it (`resources/js/equipment-scanner.js`).
- **Join form with a silent server (#17):** it stayed on "Sending…". It now gives up after 30 seconds, keeps the answers and lets the person send again. Sending again never makes a second application (`resources/js/join-form.js`).
- **Hero button at 280px (#11):** "Join the team" lost its last word. Below 320px the OPEN mark is hidden (`resources/css/immersive.css`).

Check: `python tests/e2e/break_it.py <base_url>` (demo seed on a scratch database).

## Still open
In [[Backlog]]: very large text (#6) and missing Tagalog (#16).

## Not tested
Real phones, the Android app, and blocked location or notifications.
