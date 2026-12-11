# Phone app step 1: install the site and get push messages
Status: built and reviewed 2026-12-11 on `feature/phone-push` (on top of `feature/regular-volunteers`); real phone test on the live site pending
Phase: 7 (post-launch feature)
Goal: Members put the site on their phone like an app, and every bell message also shows up as a phone message, even when the site is closed.
Users: member, branch-admin, super-admin (signed in only)
Why: a ministry tester asked for phone messages that people notice. Today members only see the bell when the site is open, or an email.

## Decided by the owner (2026-12-11)
- Build both, web first: step 1 is this spec (Android and iPhone). Step 2 is an Android app with a loud alarm 2 hours before a duty, with its own spec later.

## What members see
**Dashboard card**, only while this phone is off and the browser can do it. "Not now" hides it on this phone for 30 days:
```
Get duty messages on this phone
See new duties and reminders even when the site is closed.
[ Turn on ]   Not now
```
**iPhone, not on the home screen yet** (Apple allows push only there, iOS 16.4 or later):
```
Get duty messages on this iPhone
1. Tap Share, then "Add to Home Screen".
2. Open COG Audio from your home screen and sign in there.
3. Tap "Turn on".
```
**Settings > new card "This phone"**
```
Phone messages     On for this phone      [ Turn off ]
                   [ Send a test message ]
```
Other states: Off; Blocked ("You blocked messages for this site. Allow them in your browser settings."); this browser can't do it.

**The message on the phone:** the bell title, the duty time under it, and the logo. Tapping it opens the same page the bell opens and marks it as read. If they are signed out, they sign in first.

## Rules
- Every message that goes in the bell is also pushed: duties, declines, swaps, reminders, gear returns, announcements, and join applications for admins. No new kinds of messages.
- The browser's permission question appears only after a tap on "Turn on".
- One switch per phone. It does not change the email choices.
- A problem with push never stops the bell or the email.
- A duty reminder is dropped once the duty has started. Other messages wait up to 1 day for a phone that is off.
- Phone messages follow the phone's silent setting. The loud alarm is step 2.
- The words can show on a locked screen, including an applicant's name on an admin's phone.

## Module: `App\Services\PhonePush` (the only place that knows about push)
- `ready(): bool`: are the push keys set? If not, the card and settings section stay hidden and nothing is sent.
- `turnOn(User $user, array $subscription): void`: save this phone. A phone already saved for someone else moves to this user. Validation error when the address is not a known push service. At most 5 phones per person; the oldest one is replaced.
- `turnOff(User $user, string $endpoint): void`: forget this phone. Unknown or another person's phone: nothing happens.
- `turnOffAll(User $user): void`: forget every phone.
- `send(DatabaseNotification $notice): int`: send one bell message to its owner's phones, in their language. Returns how many phones accepted it. Dead phones are removed.
- `test(User $user, string $endpoint): bool`: send a test message to this phone only.

**Seam:** one listener on Laravel's `NotificationSent` event for the `database` channel queues a job that calls `send()`. None of the notification classes change, and new kinds get push by themselves. Words come from `App\Support\NoticeText`, like the bell.

## Screens / routes (all signed in)
- `POST /phone-push` turn on, `DELETE /phone-push` turn off, `POST /phone-push/test` test message. All throttled.
- `GET /notifications/{id}/open`: marks own message read and goes to its page (today's `read` route is POST, which a phone message cannot open). Uses the same safe-link check. Another person's id gives 404.
- `public/app.webmanifest`, `public/sw.js`, icons 192 and 512 plus a padded Android one, resized from the existing logo. Linked on the login page and signed-in pages only, so visitors are not asked to install.
- The app opens at `/login`, which already sends signed-in people to their own home.

## Data changes
- New table `push_subscriptions` (from the package): owner, address, two keys, encoding, dates. No existing table changes.

## Security and privacy
- The browser gives the server a web address to send to. Only `https` addresses of Google, Mozilla, Apple and Microsoft push services are accepted, so nobody can make the server call another address. Redirects are not followed.
- Signing out turns this phone off, so the next person on a shared phone does not get the messages. The server does this even when JavaScript fails.
- If the session ends by itself, the phone stays on.
- Changing, resetting or getting a temporary password turns off all phones. Deleting an account removes its phones.
- `VAPID_PRIVATE_KEY` is a secret: `.env` only, empty in `.env.example`.
- `sw.js` only shows messages and opens links. It never stores pages, so signed-in pages stay off the phone.

## New package (needs the owner's OK)
- `laravel-notification-channels/webpush` 13.x (MIT, works with Laravel 13.13+, includes `minishlink/web-push`). Encrypting push messages ourselves would be risky. It is used for storing phones and sending; tests fake the sending with `Http::fake()`.
- Its current parts need PHP 8.4 or newer. The app already needs that, so nothing changes on the server.

## Out of scope
- Android app and loud alarm (step 2), using the site offline, a switch per kind of message, admins seeing who turned it on, number on the app icon.

## Slices
1. Package, table, `PhonePush` and its tests (wrong addresses, other people's phones, 5 phone limit, dead phones).
2. Bell messages go to phones: listener, queued job, words in English and Tagalog, reminder expiry, `open` route.
3. App file, icons, `sw.js` and the turn on/off code in the browser.
4. Settings section, dashboard card, iPhone steps, sign-out and password rules. Phone, tablet, PC, light and dark.
5. Review, full tests, `DEPLOY.md`, `.env.example`, brain. Then a test on a real Android phone and a real iPhone on the live site.

## Owner steps
- Approve and run the package command.
- On the live site: create the push keys once and never change them (new keys mean everyone has to turn it on again). Keep the queue worker and the scheduler running.
- Share only `https://cogaudioministry.online`. Push is tied to the address.

## As built (2026-12-11)
- `Services/PhonePush`: the module (see the interface above).
- `Support/PushAddress`: allows only the push services of Google, Mozilla, Apple and Microsoft.
- `Support/ThisPhone`: encrypted httpOnly cookie `cog_phone` says which phone this browser is.
- `Jobs/SendPhonePush`: one try.
- Listeners: `QueuePhonePush` (bell message sent, queues the job), `TurnPhoneOffOnSignOut`, `TurnOthersPhoneOffOnSignIn`.
- `User` model hooks: password change turns all phones off; deleting an account removes its phones.
- `resources/js/phone-push.js` (browser side), `public/sw.js` (shows messages and opens links only).
- `webpush` 13.0.1 ignores its own `client_options`, so `AppServiceProvider::bindPushClient` builds the client (10 s timeout, no redirects).
- Review fix: on a shared phone whose session ended by itself, another person signing in turns the first person's messages off.
- The card also shows on the admin home and on computers. It still says "this phone". An iPad sees "this iPhone". Wording is a follow-up (see [[Backlog]]).
- If `BCRYPT_ROUNDS` ever changes, Laravel re-saves passwords at login, so each person's phones turn off once.
- On Windows, PHP needs `OPENSSL_CONF` to make push keys. Without it one test skips.
- Local and tests: with no keys the feature is hidden.
- Production steps are in `DEPLOY.md` "Phone messages". Run `migrate` before or with the deploy, because password changes use the new table.

Tasks: the slices above
Notes / decisions: [[regular-volunteers]], [[live-notifications]], [[tagalog-strings]], [[phone-push-decisions]]
