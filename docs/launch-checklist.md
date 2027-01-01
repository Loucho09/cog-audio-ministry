# Launch checklist

One page to tick on launch day. Every command and config file is in `LAUNCH-DAY.md`; the step numbers below (`LD 4`) point there. Background: `DEPLOY.md` (how), `RUNBOOK.md` (day to day), `PRODUCTION-CHECKLIST.md` (sign-off).

Replace `<your-domain>`, `<db-name>`, `<db-user>` and `/var/www/cog-audio` with your real values.

## Before the day

- [ ] Merge the ready branch into `main` and push. `qa/full-check` holds everything (release/v1 + dashboards, account settings, admin restyle, duty response alerts, live notifications, QA fixes). Newest ready branch: `feature/mobile-perf` (contains qa/full-check + mobile-pass + mobile perf). Merge the newest one you signed off.
- [ ] Domain bought, DNS access confirmed.
- [ ] Host gives PHP 8.2+, MySQL 8, SSH, cron, Supervisor (best). Asked the host whether a proxy/CDN sits in front (needed for `TRUSTED_PROXIES`).
- [ ] Gmail App Password created for the ministry sender address (Google Account → Security → 2-Step Verification on → App passwords → "COG Audio site"). Stored in your password manager. Shown only once.

## Server and domain

- [ ] **LD 1** PHP version and extensions OK, repo cloned, `composer install --no-dev --optimize-autoloader`, `npm ci && npm run build` (or upload `public/build`).
- [ ] PHP limits: `upload_max_filesize = 26M`, `post_max_size = 30M`, `memory_limit = 256M`.
- [ ] **LD 2** DNS `A` record points to the server; document root is `/var/www/cog-audio/public`.
- [ ] **LD 2** Let's Encrypt certificate (`certbot`), `http://` redirects to `https://`. (The app also forces HTTPS when `APP_ENV=production`.)
- [ ] **LD 3** Empty MySQL database `utf8mb4_unicode_ci` with its own user (not `root`).

## Production `.env` (every key; no secrets in this file)

Start from `cp .env.example .env`, then `php artisan key:generate`. After editing: `chmod 640 .env`. Never commit `.env`.

**You must set these:**

| Key | Value |
| --- | --- |
| `APP_NAME` | `"COG Audio Ministry"` |
| `APP_ENV` | `production` |
| `APP_KEY` | filled by `key:generate`; keep a copy in your password manager |
| `APP_DEBUG` | `false` |
| `APP_URL` | `https://<your-domain>` (no trailing slash) |
| `APP_TIMEZONE` | `Asia/Manila` |
| `TRUSTED_PROXIES` | empty if no proxy; `*` or proxy IPs if Cloudflare/host proxy is in front |
| `SEED_DEMO` | `false` |
| `LOG_LEVEL` | `warning` |
| `DB_CONNECTION` | `mysql` |
| `DB_HOST` / `DB_PORT` | `127.0.0.1` / `3306` (or host values) |
| `DB_DATABASE` / `DB_USERNAME` / `DB_PASSWORD` | from the database step (secret) |
| `SESSION_DRIVER` | `file` |
| `SESSION_SECURE_COOKIE` | `true` |
| `QUEUE_CONNECTION` | `database` |
| `CACHE_STORE` | `database` (or `file`; never `array`) |
| `MAIL_MAILER` | `smtp` |
| `MAIL_SCHEME` | empty (587 uses STARTTLS) |
| `MAIL_HOST` | `smtp.gmail.com` |
| `MAIL_PORT` | `587` |
| `MAIL_USERNAME` | ministry Gmail address |
| `MAIL_PASSWORD` | Gmail App Password, 16 letters, no spaces (secret) |
| `MAIL_FROM_ADDRESS` | same Gmail address |
| `MAIL_FROM_NAME` | `"${APP_NAME}"` |
| `MINISTRY_EMAIL` | public contact email |
| `MINISTRY_FACEBOOK_URL` | Facebook page URL |
| `MINISTRY_LIVESTREAM_URL` | empty (uses Facebook) or live link |
| `MINISTRY_MESSENGER_URL` | empty (uses `https://m.me/COGAudioDasma`) |
| `MINISTRY_ADDRESS` | empty (uses COG Dasma's address) |
| `MINISTRY_VISION` / `MINISTRY_MISSION` | empty shows "Coming soon" |
| `MINISTRY_YEARS_SERVING` | empty hides the stat |
| `MINISTRY_SHOW_TEAM` | `false` until the team list is ready |

**Keep the `.env.example` value** (change only if you know why): `APP_LOCALE`, `APP_FALLBACK_LOCALE`, `APP_FAKER_LOCALE`, `APP_MAINTENANCE_DRIVER`, `BCRYPT_ROUNDS`, `LOG_CHANNEL`, `LOG_STACK`, `LOG_DEPRECATIONS_CHANNEL`, `SESSION_LIFETIME`, `SESSION_ENCRYPT`, `SESSION_PATH`, `SESSION_DOMAIN`, `BROADCAST_CONNECTION`, `FILESYSTEM_DISK`, `VITE_APP_NAME`, `MINISTRY_NAME`, `MINISTRY_SUBHEADER`, `MINISTRY_TAGLINE`, `MINISTRY_VERSE_TEXT`, `MINISTRY_VERSE_REFERENCE`.

**Not used (leave empty):** `MEMCACHED_HOST`, `REDIS_CLIENT`, `REDIS_HOST`, `REDIS_PASSWORD`, `REDIS_PORT`, `AWS_ACCESS_KEY_ID`, `AWS_SECRET_ACCESS_KEY`, `AWS_DEFAULT_REGION`, `AWS_BUCKET`, `AWS_USE_PATH_STYLE_ENDPOINT`.

## App setup

- [ ] **LD 5** `php artisan migrate --force` then `php artisan db:seed --force` (branches, roles, services, skills, placeholders; no demo accounts in production).
- [ ] **LD 6** Super-admin, in a real terminal: `php artisan ministry:create-super-admin --name="Your Full Name" --email="you@example.com"` (password asked twice, 10+ characters).
- [ ] **LD 7** `php artisan storage:link`
- [ ] **LD 7** Gallery thumbnail backfill: `php artisan gallery:thumbnails`
- [ ] **LD 7** `storage` and `bootstrap/cache` owned by the web user, `775`; then `php artisan optimize`.
- [ ] Mail test: submit a join application (smoke test step 3) and confirm the email arrives.

## Background jobs

- [ ] **LD 8** Queue worker: Supervisor file `/etc/supervisor/conf.d/cog-audio-worker.conf` (full config in LAUNCH-DAY step 8), `supervisorctl reread && update && start cog-audio-worker:*`, `status` shows RUNNING. No Supervisor: use the cron fallback in the same step.
- [ ] **LD 9** Scheduler cron: `* * * * * cd /var/www/cog-audio && php artisan schedule:run >> /dev/null 2>&1`. `php artisan schedule:list` shows `duty:send-reminders` and `announcements:publish-due`.
- [ ] **LD 10** MySQL daily backup cron (02:00 `mysqldump | gzip`), storage backup (02:15), 14-day cleanup (02:30). Password in `~/.my.cnf`, not in the cron line.
- [ ] **LD 10** One backup taken now and restored into a throwaway database; row count checked; throwaway dropped.

## Phone smoke test (real phone, mobile data) — LD 11

- [ ] Homepage loads in light and dark, no sideways scroll.
- [ ] `http://` jumps to `https://`.
- [ ] Join application with a second email; super-admin gets the email.
- [ ] Approve it in `/admin`; set-password email arrives; set password; land on login with "password set"; log in lands on member home.
- [ ] Log out; 5 wrong passwords in a minute shows "Too many tries. Please wait a minute and try again."
- [ ] As the member, open `/admin`: sent back to member home.
- [ ] Upload a gallery photo in `/admin`; it shows on the homepage.
- [ ] `/scan` asks for camera permission and reads a printed QR label.
- [ ] Delete the test application, member and photo.

## After

- [ ] **LD 12** Lighthouse on the live site (mobile + desktop); scores into `PRODUCTION-CHECKLIST.md`. Check `/sitemap.xml` and `/robots.txt`.
- [ ] **LD 13** Replace the old Google Form link and QR everywhere with `https://<your-domain>/join`.
- [ ] **LD 14** Replace or remove placeholder gallery and team items; create branch admins; tick `PRODUCTION-CHECKLIST.md`.
- [ ] Rollback steps known (bottom of `LAUNCH-DAY.md`). Never run `migrate:fresh` on the live site.
