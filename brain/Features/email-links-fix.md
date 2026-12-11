# Email links still work when the button does not
Status: built and committed on branch fix/email-links (2026-12-11), not merged
Phase: 7 (post-launch)
Goal: A member can always get from an email to the site, even when the mail app blocks the button or the email is from before the domain move.
Users: member | branch-admin | super-admin

## Why
- The owner tapped the button on an iPhone and nothing happened. The email was in Spam, where mail apps can turn links off (suspected, not proven on the phone). The button itself passed a tap test in Chromium at iPhone width.
- `cogaudioministry.online` was registered on 2026-12-11, and spam filters distrust very new domains. Code cannot change that.
- The owner decided to keep sending through Gmail (Titan and Resend declined 2026-12-11).
- Since the move, links to `cogaudioministry.laravel.cloud` answered 400, because only the `APP_URL` host is trusted.

## What changes
1. Line under every button: move the email from Spam to the inbox, or type the site's address and log in. Account emails (set password, reset password, confirm email) carry a one-time link, so they show the full link to copy instead.
2. The old address forwards to the same page on `APP_URL` (`App\Http\Middleware\ForwardOldAddress`, `ministry.old_host`, env `MINISTRY_OLD_HOST`, empty = off).

## Security
- Only that one host is forwarded, GET and HEAD only, always to the host in `APP_URL`, never to a host from the request. Every other unknown host still gets a 400.
- No forwarding when `APP_URL` is empty or is the old host itself, so it cannot loop (empty case found in review, test added).
- "Confirm this email" links from before the move still fail: their signature covers the old address. The member can send a new link from Settings.

## Data changes
None. No new packages.

## Out of scope
Phone (push) notifications: parked in [[Backlog]]. A new mail service.

Notes / decisions: related [[email-console-design]], [[recovery-email]]
