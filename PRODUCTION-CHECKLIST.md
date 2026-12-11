# PRODUCTION-CHECKLIST.md

Tick every box before going live. Launch-day order is in `LAUNCH-DAY.md`; details in `DEPLOY.md`.

Boxes ticked with *(code, release/v1)* were verified on this machine during the release run (2026-12-04; see `brain/Reports/release-v1.md`). Everything else is for the owner on the live server.

## Server and config

- [ ] `APP_ENV=production`, `APP_DEBUG=false`, fresh `APP_KEY`. `.env` is not in git.
- [ ] `APP_URL=https://<your-domain>` is exact.
- [ ] HTTPS works on `<your-domain>`. `http://` redirects to `https://`.
- [ ] `SESSION_SECURE_COOKIE=true`. `SESSION_DRIVER` is `file` or `redis`.
- [ ] `CACHE_STORE` supports atomic locks (`database`, `file` or `redis`, not `array`).
- [ ] `TRUSTED_PROXIES` set if a proxy or CDN is in front (so rate limits see real visitor IPs).
- [ ] PHP `upload_max_filesize` is 4M or more. PHP `gd` extension is enabled (`php -m`).
- [ ] MySQL: database backup taken, then `php artisan migrate --force` ran clean.
- [x] Migrations and seeding tried once on a MySQL 8 copy (tests use SQLite). *(code, release/v1: MySQL 8.0.46, empty DB `cog_audio_test_release_check`: migrate + seed, second migrate, reset + re-migrate all clean; DB dropped)*
- [ ] No demo data on the live site. `SEED_DEMO` is not set. Demo emails (`@cog<branch>.audio`) do not exist.
- [ ] Only the manually created super-admin exists (`php artisan ministry:create-super-admin`).
- [ ] `php artisan storage:link` done (when `PHOTO_DISK=public`). Uploaded photos load.
- [ ] Laravel Cloud only: public bucket attached with the disk name in `PHOTO_DISK`. An uploaded photo is still there after a redeploy.
- [ ] `php artisan gallery:thumbnails` run once.
- [ ] `php artisan optimize` run. `storage` and `bootstrap/cache` are writable.
- [ ] `npm ci && npm run build` run on this release (the site and `/admin` skin need `public/build`, incl. `admin-skin.css` and `admin-home.css`).
- [ ] Web server document root is `public/`. `.env` is not reachable from the browser.

## Mail, queue, scheduler

- [ ] Mail provider set in `.env` (not `MAIL_MAILER=log`). App Password used for Gmail.
- [ ] Test email sent and received (for example, submit a join application).
- [ ] Queue worker is running (Supervisor or cron). It restarts after a server reboot.
- [ ] Scheduler cron line is in place: `* * * * * php artisan schedule:run`. `php artisan schedule:list` shows `duty:send-reminders` and `announcements:publish-due`.

## Content (owner)

- [ ] Real contact details set: `MINISTRY_EMAIL`, `MINISTRY_FACEBOOK_URL`.
- [ ] TODO content decided or left hidden on purpose: `MINISTRY_ADDRESS`, `MINISTRY_MESSENGER_URL`, `MINISTRY_VISION`, `MINISTRY_MISSION`, `MINISTRY_YEARS_SERVING`, team list (Meet the Team shows once someone is featured and published).
- [ ] Service schedule in Filament is correct.
- [ ] Real gallery photos uploaded. Placeholder gallery items and placeholder team members (both seed in production) replaced or removed in Filament.
- [ ] Everyone shown in gallery photos agreed to be shown (photo consent).
- [ ] Official logo is at `public/images/logo.png`.
- [ ] The old Google Form QR code or link is replaced with `https://<your-domain>/join` (print, Facebook, posters).

## Search and speed

- [ ] `https://<your-domain>/sitemap.xml` loads.
- [ ] `https://<your-domain>/robots.txt` loads and points to the sitemap.
- [x] Each public page has a title and description (and Open Graph tags). *(code, release/v1)*
- [ ] Lighthouse 90+ on the homepage (mobile and desktop) for Performance, Accessibility, Best Practices, SEO. Run in Chrome DevTools on the live site, in a private window.
- [ ] Small-text contrast in light and dark mode is fine (for example the "DASMARIÑAS" eyebrow).

## Smoke tests

Use a real phone (or 360px width) on the live URL.

- [ ] Homepage loads on a phone at 360px. No sideways scrolling. Light and dark mode both fine.
- [ ] Homepage loads on desktop.
- [ ] Join form: submit a test application. Success message shows. The branch admin and super-admin get the email.
- [ ] Approve the test application in Filament. The applicant gets the set-password email and can set a password.
- [ ] Login works for a member. Wrong password is rate limited after repeated tries.
- [ ] Member dashboard shows the member's own duties and announcements.
- [ ] A member opening `/admin` is denied.
- [ ] Super-admin logs in at `/admin` and sees all branches.
- [ ] Branch admin sees only their own branch's records.
- [ ] `/admin/reports` loads for an admin.
- [ ] Equipment QR scan works on a phone over HTTPS (camera permission asked and scan works).
- [ ] A queued email arrives (announcement or duty email), so the worker is proven.
- [ ] Upload a gallery photo in Filament. It shows on the homepage.
- [ ] Delete the test application, test member and test photo afterwards.

## Security review (owner)

- [x] Roles: only the super-admin can assign roles. A branch admin cannot. *(code, release/v1: tests)*
- [x] Branch scoping: a branch admin cannot open another branch's records by changing the URL. *(code, release/v1: tests + browser check)*
- [x] File uploads: only images, size limit works. *(code, release/v1: tests)*
- [x] Login and password-reset rate limiting works. *(code, release/v1: tests)*
- [x] `composer audit` shows no unresolved advisories. *(code, release/v1: laravel/framework 13.45.0)*
- [x] `php artisan test` and `./vendor/bin/pint` pass on the release commit. *(code, release/v1)*

## Runbook

- [ ] `RUNBOOK.md` read. Backup job is scheduled and one restore was tried.
