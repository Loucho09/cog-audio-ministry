# Accounts redesign: what to test before main
Date: 2026-12-11. Branch: `feature/accounts-platinum`. Spec: [[accounts-platinum]]. Choices made overnight: [[accounts-platinum-look]].

Not merged and not pushed. No migration, route, role or package changed.

## Already checked
- Full tests: 2,867 passed, 2 skipped, 0 failed. Pint and the build are clean.
- As super admin, 27 pages at 360, 768, 834, 1024 and 1280: no errors, no sideways scroll, no cut-off buttons.
- As a member, 5 pages at the same sizes: no sideways scroll, no button under 44px.
- Dark mode: looked at Overview, Members and Settings on PC size.
- `/join` and the Week board looked at. The homepage, login and join page files are not changed by this branch.

## Admin (PC, then phone)
- [ ] Overview: boxes, To do, This week faders, Edit and Unpin, branch buttons
- [ ] Join applications: tabs, search, open one, Approve and Reject
- [ ] Members: search, Filters, Open, the "..." menu, tick a few rows
- [ ] Events: list on a tablet, New event, Save
- [ ] Gallery and Team: photo cards, add a photo, change the order
- [ ] Announcements: make one, pin it, unpin it
- [ ] Reports: change the period, download both files
- [ ] Week board: the page is the same as before, only the menu is new
- [ ] Sign in as a branch admin: only that branch shows

## Member (phone first)
- [ ] Home: "Yes, I'll serve" and "I can't" with a reason
- [ ] Ask for cover, offer to cover, add a day you can't serve
- [ ] Menu: Home, Duties, Scan, Alerts, Me
- [ ] Scan a real gear sticker with the camera, borrow it, bring it back
- [ ] Alerts: read one, read all
- [ ] Profile and Settings: save, change the language, dark mode

## Not tested by Claude
- The admin pages in a browser as a branch admin (automatic tests only)
- A real phone and a real camera, Safari, Firefox, a screen reader
- The new Tagalog lines (search for `TODO owner check` in `lang/tl`)

## Before production
1. Security update: `composer audit` lists 10 advisories (8 medium in Laravel and Carbon, 2 low in Guzzle), published this month. Laravel 13.46.0, Carbon 3.15.2 and Guzzle 8.7.0 fix them. Command: `composer update laravel/framework guzzlehttp/guzzle --with-dependencies`, then run the tests and commit `composer.lock`.
2. Run the security audit and follow `PRE-LAUNCH.md`.
3. Merge and push (owner only). The server must run `npm ci && npm run build`: this work adds new CSS files.
