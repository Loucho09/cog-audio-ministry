# DEPLOY.md

How to put COG Audio Ministry on a live server. Written for the owner and a future maintainer.

Replace `<your-domain>` with the real domain. Never commit `.env`.

Launch day itself: follow `LAUNCH-DAY.md` (the short, ordered owner list). This file has the background.

## 1. Server requirements

- PHP 8.4.1 or newer (CLI and web).
- PHP extensions: `bcmath`, `ctype`, `curl`, `dom`, `fileinfo`, `gd`, `intl`, `json`, `mbstring`, `openssl`, `pdo_mysql`, `tokenizer`, `xml`, `zip`.
  - `gd` is needed for gallery thumbnails.
  - `intl` is needed by Filament (the admin panel).
- MySQL 8.
- Composer 2.
- Node.js 20 or newer and npm (only to build the CSS/JS; can be done on your own computer instead).
- A web server (Nginx or Apache) whose document root is the `public/` folder.
- HTTPS certificate for `<your-domain>` (Let's Encrypt is free).
- Ability to run a background process (Supervisor) or at least a cron job.

Check PHP extensions:

```bash
php -v
php -m
```

## 2. PHP settings

Set these in `php.ini` (or the host's PHP panel):

```ini
upload_max_filesize = 26M
post_max_size = 30M
memory_limit = 256M
```

`upload_max_filesize` must be at least 26M: practice songs are up to 25 MB per file. Several files picked together are still sent one file per request, so `post_max_size` only has to fit one. The web server's own limit (Nginx `client_max_body_size`) must be at least 30M too. Restart PHP-FPM after changing it.

## 3. First deploy

1. Get the code onto the server:

   ```bash
   cd /var/www
   git clone <repo-url> cog-audio
   cd cog-audio
   ```

2. Install PHP packages (no dev packages):

   ```bash
   composer install --no-dev --optimize-autoloader
   ```

3. Build the front end:

   ```bash
   npm ci
   npm run build
   ```

4. Create the `.env` file and a fresh key:

   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

5. Edit `.env` with the values in section 4. Do this BEFORE seeding.

6. Create an empty MySQL database and a MySQL user for it. Put the details in `.env`.

7. Run the migrations:

   ```bash
   php artisan migrate --force
   ```

8. Seed the base data (branches, roles, services, skills, gallery and team placeholders):

   ```bash
   php artisan db:seed --force
   ```

   - Gallery and team placeholders DO seed in production. Replace or remove them (see PRODUCTION-CHECKLIST.md).
   - In production the seeder skips all demo data (fake members, duties, applications). Demo data only loads if `SEED_DEMO=true`.
   - Never set `SEED_DEMO=true` on a live site. Demo accounts have a known password.
   - Do not copy `.env.example` as-is: it says `APP_ENV=local`, which would load the demo accounts.

9. Link public storage (uploaded photos, when `PHOTO_DISK` is `public`):

   ```bash
   php artisan storage:link
   ```

10. Create the thumbnails for gallery photos (needs the `gd` extension):

    ```bash
    php artisan gallery:thumbnails
    ```

11. Create the super-admin account (see section 5).

12. Set file permissions (section 8).

13. Cache the config, routes and views:

    ```bash
    php artisan optimize
    ```

14. Start the queue worker (section 6) and add the scheduler cron (section 7).

15. Open `https://<your-domain>` and run the smoke tests in `PRODUCTION-CHECKLIST.md`.

## 4. Production `.env` values

No secrets here. Fill the real values only on the server.

| Key | Production value | Notes |
| --- | --- | --- |
| `APP_NAME` | `"COG Audio Ministry"` | |
| `APP_ENV` | `production` | Required. Turns off demo seeding. |
| `APP_KEY` | from `php artisan key:generate` | Fresh key. Never reuse the local one. Back it up safely. |
| `APP_DEBUG` | `false` | Never `true` live. |
| `APP_URL` | `https://<your-domain>` | Must be exact. Emails build admin links from it. |
| `APP_TIMEZONE` | `Asia/Manila` | |
| `LOG_LEVEL` | `warning` | |
| `DB_CONNECTION` | `mysql` | |
| `DB_HOST` | `127.0.0.1` (or host's value) | |
| `DB_PORT` | `3306` | |
| `DB_DATABASE` | your database name | |
| `DB_USERNAME` | a dedicated user, not `root` | |
| `DB_PASSWORD` | strong password | |
| `SESSION_DRIVER` | `file` (or `redis`) | See below. |
| `SESSION_SECURE_COOKIE` | `true` | Cookies only over HTTPS. |
| `SESSION_LIFETIME` | `120` | |
| `QUEUE_CONNECTION` | `database` | Needs the queue worker. |
| `CACHE_STORE` | `database` (or `file`, `redis`) | Must support atomic locks. The join form uses `Cache::lock`. Do NOT use `array`. |
| `MAIL_MAILER` | `smtp` | Not `log`. |
| `MAIL_HOST` | `smtp.gmail.com` | If using Gmail. |
| `MAIL_PORT` | `587` | |
| `MAIL_USERNAME` | the ministry sender address | |
| `MAIL_PASSWORD` | Gmail App Password | Create it in the Google account. Not the normal password. |
| `MAIL_FROM_ADDRESS` | the ministry sender address | |
| `MAIL_FROM_NAME` | `"${APP_NAME}"` | |
| `TRUSTED_PROXIES` | the real proxy IPs or ranges, comma separated | Set when the host or Cloudflare sits in front. Lets the throttles see the real visitor IP. Use the host's proxy IPs, or for Cloudflare the ranges listed at https://www.cloudflare.com/ips/ (IPv4 and IPv6, CIDR is fine). Use `*` only as a last resort, and only if the server cannot be reached directly (firewall allows only the proxy); otherwise anyone can fake their IP and get past the login and join-form limits. |
| `PHOTO_DISK` | `public` on a normal server, `photos` on Laravel Cloud | Where team and gallery photos are kept. See "Photos on Laravel Cloud" below. |
| `VAPID_PUBLIC_KEY`, `VAPID_PRIVATE_KEY` | the two push keys | Turns on phone messages. See "Phone messages" below. The private key is a secret. |
| `VAPID_SUBJECT` | empty, or `mailto:` and the ministry email | Contact for the push services. Empty uses `APP_URL`, which must then be `https`. |
| `ANDROID_CERT_SHA256` | empty until the app's signing key exists | Fingerprint of the Android app's signing key. See "Android app" below. Not a secret. |
| `ANDROID_DOWNLOAD_URL` | empty until the app file is online | Where members download the app. Must start with `https://`. Empty hides the install steps. |
| `ANDROID_VERSION` | empty until the app file is online | `versionCode` of that file: a whole number. A higher number than on a phone makes the app say there is a newer version. |
| `SEED_DEMO` | leave unset | Only `true` for demo data. Never live. |
| `MINISTRY_*` | see below | Contact details and flags. |

Ministry settings (all optional, empty hides the matching link or section):

| Key | What it does |
| --- | --- |
| `MINISTRY_EMAIL` | Public contact email. |
| `MINISTRY_FACEBOOK_URL` | Facebook link. Must start with `https://`. |
| `MINISTRY_LIVESTREAM_URL` | Where the WATCH link goes when live. Defaults to Facebook. |
| `MINISTRY_MESSENGER_URL` | Messenger link. Must start with `https://`. Empty uses `https://m.me/COGAudioDasma`. |
| `MINISTRY_ADDRESS` | Church address for Contact, its map and the footer. Empty uses COG Dasma's address. |
| `MINISTRY_VISION`, `MINISTRY_MISSION` | About section text. TODO: owner to provide. |
| `MINISTRY_YEARS_SERVING` | Number. Empty hides the stat. TODO: owner to provide. |

"Meet the Team" has no setting: it shows by itself when at least one person in `/admin` → Team is featured and published. To hide it, unfeature everyone.

Branch-admin limit per branch is in `config/ministry.php` (`branch_admin_limit`), not `.env`.

Session driver: `SESSION_DRIVER=database` adds a row for every visitor and the table grows. Use `file` (single server) or `redis`.

Cache store: `database`, `file` and `redis` all support atomic locks. If you use `database`, the `cache_locks` table comes from the migrations.

### Photos on Laravel Cloud

Laravel Cloud starts every deploy with an empty disk, so photos kept on the server are lost. Keep them in a bucket:

1. Add a Laravel Object Storage bucket to the environment. File visibility: **public**. Disk name: `photos`. Do not make it the default disk.
2. Set `PHOTO_DISK=photos`, then deploy. Attach the bucket first: if the name does not match a disk, uploaded photos do not show and new uploads fail (see the log).
3. Run `php artisan gallery:thumbnails`.
4. Photos lost before this must be uploaded again in `/admin`. Redeploy once and check they are still there.

Never set `visibility` on the bucket's disk. The bucket is public as a whole and refuses per-file visibility. The bucket is paid by usage (see `SPENDING-LIMITS.md`). `php artisan storage:link` is not needed for it.

### Phone messages

Members can turn on messages on their phone (dashboard or Settings > This phone). Without the keys the feature is off and nothing shows.

1. Create the keys once, on the server or in the Laravel Cloud "Commands" tab:

   ```bash
   php artisan webpush:vapid --show
   ```

   `--show` only prints them. Without it the command writes to a `.env` file, which Laravel Cloud does not keep.
2. Put both values in the environment variables, then deploy (or run `php artisan optimize` again).
3. Keep a safe copy with the other secrets. **Never change the keys**: every phone would stop getting messages until its owner taps "Turn on" again.
4. The queue worker and the scheduler must be running (sections 6 and 7).
5. Test: sign in on an Android phone with Chrome, open Settings > This phone, tap "Turn on", then "Send a test message". On an iPhone (iOS 16.4 or newer) first add the site to the home screen and open it from there.

- Needs HTTPS. Phones are tied to the exact web address, so share only one address. Moving to a new domain means everyone turns it on again.
- The server must be able to call the push services of Google, Mozilla, Apple and Microsoft (outgoing HTTPS).
- If messages stop, look in the log for "Phone message not accepted". Status 401 or 403 usually means the keys are wrong or were changed.

### Android app

The app gets a member's next duties from this site, so it can ring before them. Making the signing key, building the signed file, where to put it and testing on real phones: `android/RELEASE.md`.

1. Run `php artisan migrate --force` (new table `alarm_phones`). Nothing else is needed for the server part.
2. When the signing key exists, set `ANDROID_CERT_SHA256` to its SHA-256 fingerprint: 32 pairs with colons, like `AA:BB:...`. Print it with `keytool -list -v -keystore <file>` (the `SHA256:` line; not the `apksigner` form, which has no colons). Use commas for more than one. Then deploy (or run `php artisan optimize` again).
3. Open `https://<your-domain>/.well-known/assetlinks.json`. It must show the fingerprint. "Not found" means the value is empty or not written correctly.

**Giving out the app, or a new version**

1. In `android/app/build.gradle.kts` raise `versionCode` by 1 and set `versionName`. Build the release file and sign it with the same key as always. With another key, phones refuse the update.
2. Upload the signed APK to a place that opens without signing in, over `https`. Give every version its own file name, so nobody gets an old copy from a cache.
3. Open the address on a phone. It must download the file.
4. Only then set `ANDROID_DOWNLOAD_URL` to that address and `ANDROID_VERSION` to the `versionCode` of the file (`.\gradlew.bat -q printVersion`), the version last; one deploy for both is fine. Then deploy (or run `php artisan optimize` again).
5. Check: Settings on an Android phone, signed in as a member, shows "Duty alarm" with the download button. Connected phones with an older app say "There is a newer version" after they ask the site for duties, within a few hours or when the alarm screen opens.

- Never set a higher `ANDROID_VERSION` before the file is there: the app would send members to the old file.
- To stop giving out the app, empty both. Connected phones keep ringing.

Good to know:

- The fingerprint is public. The signing key and its password are secrets: never in the repo or on the server.
- Without the fingerprint the app still works, but it shows an address bar.
- The app calls `/app/pair`, `/app/duties` and `/app/phone`. A cache or bot check in front of the site must leave these and `/.well-known/` alone.
- Set `TRUSTED_PROXIES` before members connect (see the table above). The app's limits are partly per visitor address. Without it, every phone seems to come from Laravel Cloud's proxy and all members share one limit, so a busy Sunday morning could get "too many requests". Check in the logs that requests show real visitor addresses.

Changes made in code for production:

- In production the app generates `https` URLs only. The web server must still redirect `http` to `https` (section 9).
- `TRUSTED_PROXIES` is read from `.env` through `config/ministry.php`, so it still works after `php artisan optimize`. Empty means no proxy is trusted. Prefer the real proxy or Cloudflare ranges over `*` (see the table above).
- Only the host in `APP_URL` and its `www.`/bare twin are accepted (trusted hosts, `bootstrap/app.php`). Any other host name (raw IP, other subdomain) gets an error page, so health checks must send the real host name and the proxy must pass the original `Host` header. Still pick one spelling for `APP_URL` and redirect the other to it, so login "back to where you were" links keep working.
- `/sitemap.xml` is generated by the app.
- Branded error pages (403, 404, 419, 429, 500, 503) live in `resources/views/errors/`. They need no database, so they still show when MySQL is down.
- `robots.txt` is dynamic: outside production it disallows everything; in production it hides admin and member pages and points to the sitemap.

After any `.env` change, run `php artisan optimize` again (or `php artisan config:clear`).

## 5. Create the super-admin

There is an artisan command. It asks for a password and does not save it anywhere.

```bash
php artisan ministry:create-super-admin --name="Full Name" --email="you@example.com"
```

It asks for the password twice, so run it in a real terminal (piped input does not work). The password must follow the site rule (at least 10 characters). The account is created already verified, with the `super-admin` role.

Then log in at `https://<your-domain>/admin`. Create the other branch admins from there (see `RUNBOOK.md`).

## 6. Queue worker

Emails (join applications, set-password, announcements), notifications and phone messages are queued. If no worker runs, they never send.

### Option A: Supervisor (VPS)

Create `/etc/supervisor/conf.d/cog-audio-worker.conf`:

```ini
[program:cog-audio-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /var/www/cog-audio/artisan queue:work --sleep=3 --tries=3 --max-time=3600
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
user=www-data
numprocs=1
redirect_stderr=true
stdout_logfile=/var/www/cog-audio/storage/logs/worker.log
stopwaitsecs=3600
```

Start it:

```bash
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl start cog-audio-worker:*
```

Change `user` and the path to match the server.

### Option B: Shared hosting (no Supervisor)

Add a cron job that runs every minute and stops when the queue is empty:

```cron
* * * * * cd /path/to/cog-audio && php artisan queue:work --stop-when-empty --max-time=55 >> /dev/null 2>&1
```

Emails can be up to a minute late with this option.

## 7. Scheduler cron

The scheduler sends duty reminders and publishes scheduled announcements (every 5 minutes). Add one cron line:

```cron
* * * * * cd /var/www/cog-audio && php artisan schedule:run >> /dev/null 2>&1
```

Check it with:

```bash
php artisan schedule:list
```

## 8. File permissions

The web server user (often `www-data`) must be able to write to `storage` and `bootstrap/cache`.

```bash
sudo chown -R www-data:www-data storage bootstrap/cache
sudo chmod -R 775 storage bootstrap/cache
```

Keep `.env` unreadable by others:

```bash
chmod 640 .env
```

The web server document root must be `public/`, never the project root.

## 9. HTTPS

1. Get a certificate for `<your-domain>` (for example with Certbot).
2. Redirect `http` to `https` in the web server.
3. Keep `APP_URL=https://<your-domain>` and `SESSION_SECURE_COOKIE=true`.
4. The app also forces HTTPS in production.

HTTPS is required for the equipment QR scanner (phone cameras only work on HTTPS).

## 10. Update and redeploy

```bash
cd /var/www/cog-audio
php artisan down
git pull
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan optimize
php artisan queue:restart
php artisan up
```

- `queue:restart` makes the worker reload the new code. Supervisor starts it again.
- Run `php artisan gallery:thumbnails` only if old photos are missing thumbnails.
- Back up the database BEFORE migrating (see `RUNBOOK.md`).

## 11. Rollback

1. Back up the database first.
2. Put the site in maintenance: `php artisan down`.
3. Go back to the previous code:

   ```bash
   git log --oneline -5
   git checkout <previous-commit>
   composer install --no-dev --optimize-autoloader
   npm ci && npm run build
   ```

4. If the new release added migrations, roll them back, or restore the database backup:

   ```bash
   php artisan migrate:rollback --step=1 --force
   ```

   A restore from backup is safer when data changed (see `RUNBOOK.md`).
5. `php artisan optimize`, `php artisan queue:restart`, `php artisan up`.
6. Check the site.

## Notes

- Never run `php artisan migrate:fresh` on production. It deletes everything.
- Tests use SQLite. Run the migrations and the seeder once on a MySQL 8 copy before the first live deploy.
