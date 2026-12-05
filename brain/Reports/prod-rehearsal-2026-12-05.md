# Production rehearsal (local) 2026-12-05

Related: [[qa-full-check]], [[release-v1]]

Goal: run `LAUNCH-DAY.md` steps end to end on a production-like local copy before the owner launches.

## Setup
- Fresh clone of `qa/full-check` in a scratch folder.
- `composer install --no-dev --optimize-autoloader`; `npm ci && npm run build`.
- `.env` from `.env.example`: `APP_ENV=production`, `APP_DEBUG=false`, new `APP_KEY`, `SEED_DEMO=false`, `LOG_LEVEL=warning`.
- MySQL 8, empty DB `cog_audio_test_prod`.
- `QUEUE_CONNECTION=database`, `CACHE_STORE=database`, `SESSION_SECURE_COOKIE=true`, `TRUSTED_PROXIES=127.0.0.1`.
- HTTPS via a local self-signed TLS proxy (sends `X-Forwarded-Proto`) in front of `php artisan serve`.
- Mail: real SMTP mailer pointed at a local SMTP sink.
- Queue worker running.

Not covered (owner only): real server, domain, DNS, Let's Encrypt, Gmail SMTP, Supervisor, cron, real phone camera.

## Results (all PASS unless noted)
- `migrate --force` and `db:seed --force`: 4 branches, 11 services, 3 roles, 0 users (no demo data).
- `ministry:create-super-admin` works (password prompt).
- `storage:link`, `gallery:thumbnails` (6), `optimize` OK.
- `schedule:list` shows `duty:send-reminders` and `announcements:publish-due`; both run by hand without errors.
- Routes: `/`, `/join`, `/login`, `/sitemap.xml`, `/robots.txt`, `/up` return 200. `/admin` and `/dashboard` redirect to login. Unknown URL gives branded 404, no stack trace.
- Headers: HSTS, X-Frame-Options SAMEORIGIN, nosniff, Referrer-Policy, Permissions-Policy (camera=self).
- Session and XSRF cookies: Secure, SameSite=Lax; session cookie HttpOnly.
- All generated URLs are https.
- Join form at 360px submits; application saved as pending. Queued email reaches the super-admin and the MINISTRY_EMAIL inbox via SMTP; links are https.
- Super-admin approves in `/admin`. Set-password email sent to applicant; link works. After setting the password, user lands on `/login` with a status message (LAUNCH-DAY.md step 11.4 wording corrected).
- Login lockout: 5 tries per minute per email. The set-password POST shares the counter (LAUNCH-DAY.md step 11.5 wording corrected).
- Member login lands on `/dashboard`. `/admin` and `/admin/join-applications` redirect a member to `/dashboard`.
- Gallery upload in `/admin` shows on the homepage; `/storage` files served.
- 360px light and dark: no sideways scroll on `/`, `/join`, `/login`. `/scan` loads. No console errors.
- `queue:restart` stops the old worker cleanly.
- Backup: `mysqldump --single-transaction --no-tablespaces` + gzip, restored into a throwaway DB, row counts match, DB dropped.

## Lighthouse (local, self-signed HTTPS, gzip)
- Mobile `/`: Perf 76, A11y 97, BP 100, SEO 100 (LCP 1.3s, CLS 0, TBT 960ms).
- Mobile `/join`: 89 / 100 / 100 / 100.
- Desktop `/`: 97 / 97 / 100 / 100.
- Desktop `/join`: 100 / 100 / 100 / 100.
- A11y 97 = hero console key tap size (known, see [[Backlog]]).
- Mobile perf = known hero three.js cost, same as release v1. Remeasure on the real host.

## Bug found and fixed (uncommitted, on `qa/full-check`)
- Admin brand logo was requested over http:// on HTTPS pages (mixed content). On the rehearsal it hung the admin page load event.
- Cause: `app/Providers/Filament/AdminPanelProvider.php` called `asset('images/logo.png')` while the panel was registered, before HTTPS and trusted proxies were known.
- Fix: pass a closure to `->brandLogo(...)` so the URL is built per request.
- Test: `tests/Feature/Admin/AdminBrandLogoUrlTest.php` (failed before the fix, passes after).

## Docs changed
- `LAUNCH-DAY.md` step 11, items 4 and 5, now match real behaviour.

## Owner next steps (unchanged)
1. Commit this fix (say "commit").
2. Tick `brain/Decisions/qa-full-decisions.md`.
3. Merge `qa/full-check` (it contains `release/v1` and `main`).
4. Push `main`.
5. Follow `LAUNCH-DAY.md` on the real server, including the phone smoke test and Lighthouse on the live domain.
