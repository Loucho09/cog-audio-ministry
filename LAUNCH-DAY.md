# LAUNCH-DAY.md

Your steps only, in the order you do them on launch day. Each step has the command to copy.
Background and details are in `DEPLOY.md` (how) and `RUNBOOK.md` (day to day). Tick `PRODUCTION-CHECKLIST.md` as you go.

Replace `<your-domain>`, `<db-name>`, `<db-user>` and `/var/www/cog-audio` with your real values.

## Before the day

1. Merge the ready branch into `main` on your computer and push `main`. `qa/full-check` contains `release/v1` plus the later fixes; if you signed off a newer branch stacked on it (newest: `feature/mobile-perf`, which contains `qa/full-check` + `feature/mobile-pass`), merge that one instead.

   ```bash
   git checkout main
   git merge --no-ff qa/full-check
   git push origin main
   ```

2. Buy or confirm the domain. Pick a host that gives you PHP 8.4.1+, MySQL 8, SSH, cron and (best) Supervisor. Ask the host whether a proxy or CDN (for example Cloudflare) sits in front. You need that answer for `TRUSTED_PROXIES`.

3. Create the Gmail App Password for the ministry sender address:
   Google Account → Security → 2-Step Verification (turn on) → App passwords → create one named "COG Audio site". Copy the 16 letters. You only see it once.

## Launch day

### 1. Server and code

```bash
ssh <user>@<server>
php -v            # 8.4.1 or newer
php -m            # must list: bcmath ctype curl dom fileinfo gd intl mbstring openssl pdo_mysql tokenizer xml zip
cd /var/www
git clone <repo-url> cog-audio
cd cog-audio
composer install --no-dev --optimize-autoloader
npm ci
npm run build
```

No Node on the server? Run `npm ci && npm run build` on your computer and upload the `public/build` folder.

PHP settings (host panel or `php.ini`): `upload_max_filesize = 26M`, `post_max_size = 30M`, `memory_limit = 256M`.

### 2. Domain and HTTPS

1. Point the domain's DNS `A` record to the server IP. Wait until `ping <your-domain>` shows the server IP.
2. Set the web server document root to `/var/www/cog-audio/public` (never the project root).
3. Get the certificate (Let's Encrypt):

   ```bash
   sudo certbot --nginx -d <your-domain>     # or --apache
   ```

4. Make `http://` redirect to `https://` (Certbot asks; answer "redirect").

### 3. Database

Create an empty database and its own user (not `root`):

```sql
CREATE DATABASE <db-name> CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER '<db-user>'@'localhost' IDENTIFIED BY '<strong-password>';
GRANT ALL PRIVILEGES ON <db-name>.* TO '<db-user>'@'localhost';
FLUSH PRIVILEGES;
```

### 4. Production `.env`

```bash
cp .env.example .env
php artisan key:generate
nano .env
```

Set every line below. Anything not listed: keep the `.env.example` value.

| Variable | Put this |
| --- | --- |
| `APP_NAME` | `"COG Audio Ministry"` |
| `APP_ENV` | `production` (required; turns off demo data) |
| `APP_KEY` | already filled by `key:generate`. Save a copy in your password manager |
| `APP_DEBUG` | `false` |
| `APP_URL` | `https://<your-domain>` (exact, no slash at the end) |
| `APP_TIMEZONE` | `Asia/Manila` |
| `TRUSTED_PROXIES` | empty if no proxy; the proxy IPs, or the Cloudflare ranges from https://www.cloudflare.com/ips/ (comma separated), if the host or Cloudflare is in front. `*` only as a last resort, and only when the server cannot be reached directly (otherwise visitors can fake their IP and skip the login limits). On Laravel Cloud, set it before members connect: without it every phone seems to come from Laravel Cloud's proxy, so all members share one rate limit (see `DEPLOY.md`). |
| `SEED_DEMO` | `false` (never `true` live) |
| `LOG_LEVEL` | `warning` |
| `DB_CONNECTION` | `mysql` |
| `DB_HOST` / `DB_PORT` | `127.0.0.1` / `3306` (or the host's values) |
| `DB_DATABASE` / `DB_USERNAME` / `DB_PASSWORD` | from step 3 |
| `SESSION_DRIVER` | `file` |
| `SESSION_SECURE_COOKIE` | `true` |
| `QUEUE_CONNECTION` | `database` |
| `CACHE_STORE` | `database` (or `file`; never `array`) |
| `MAIL_MAILER` | `smtp` |
| `MAIL_SCHEME` | empty (port 587 uses STARTTLS) |
| `MAIL_HOST` | `smtp.gmail.com` |
| `MAIL_PORT` | `587` |
| `MAIL_USERNAME` | the ministry Gmail address |
| `MAIL_PASSWORD` | the 16-letter App Password (no spaces) |
| `MAIL_FROM_ADDRESS` | the same Gmail address |
| `MAIL_FROM_NAME` | `"${APP_NAME}"` |
| `MINISTRY_EMAIL` | public contact email (for example `cogdasmaaudio@gmail.com`) |
| `MINISTRY_FACEBOOK_URL` | the Facebook page (`https://...`) |
| `MINISTRY_LIVESTREAM_URL` | empty (uses Facebook) or the live link |
| `MINISTRY_MESSENGER_URL` | empty until you have it (hides the link) |
| `MINISTRY_ADDRESS` | empty until confirmed (hides the map) |
| `MINISTRY_VISION` / `MINISTRY_MISSION` | empty shows "Coming soon" |
| `MINISTRY_YEARS_SERVING` | empty hides the stat |
| `PHOTO_DISK` | `public` on your own server. On Laravel Cloud: `photos`, the disk name of a public bucket (see `DEPLOY.md`, "Photos on Laravel Cloud") |

Meet the Team has no setting: it shows when someone in `/admin` → Team is featured and published.

```bash
chmod 640 .env
```

### 5. Migrate and seed the base data

```bash
php artisan migrate --force
php artisan db:seed --force
php artisan db:seed --class=TrainingContentSeeder --force   # optional: training lessons fall back to code, and /admin Training lessons adds missing rows itself
```

The seeder adds branches, roles, services, skills and gallery/team placeholders. With `APP_ENV=production` it never adds demo accounts.

### 6. Create your super-admin

Run it in a real terminal (it asks for the password twice, at least 10 characters):

```bash
php artisan ministry:create-super-admin --name="Your Full Name" --email="you@example.com"
```

If your host's console cannot answer prompts (e.g. a web "run command" box), add `--send-reset-link`: no password is asked, and a "Set your password" email (valid 3 days) is sent right away. The mail settings from step 4 must already work.

```bash
php artisan ministry:create-super-admin --name="Your Full Name" --email="you@example.com" --send-reset-link
```

After you sign in, the site asks every admin (you included) to add and confirm a recovery email before `/admin` opens. If mail is down and an admin is stuck at that step, give them a short emergency pass from the server console (1 to 72 hours, default 24; it is logged as a security event):

```bash
php artisan ministry:recovery-grace you@example.com --hours=24
```

### 7. Storage, thumbnails, permissions, caches

```bash
php artisan storage:link
php artisan gallery:thumbnails
sudo chown -R www-data:www-data storage bootstrap/cache
sudo chmod -R 775 storage bootstrap/cache
php artisan optimize
```

### 8. Queue worker (Supervisor)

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

```bash
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl start cog-audio-worker:*
sudo supervisorctl status
```

No Supervisor (shared hosting)? Add this cron line instead:

```cron
* * * * * cd /var/www/cog-audio && php artisan queue:work --stop-when-empty --max-time=55 >> /dev/null 2>&1
```

### 9. Scheduler cron

```bash
crontab -e
```

Add:

```cron
* * * * * cd /var/www/cog-audio && php artisan schedule:run >> /dev/null 2>&1
```

Check: `php artisan schedule:list` shows `duty:send-reminders` and `announcements:publish-due`.

### 10. Backups and one test restore

```bash
mkdir -p ~/backups
crontab -e
```

Add:

```cron
0 2 * * * mysqldump --single-transaction --no-tablespaces <db-name> | gzip > $HOME/backups/db-$(date +\%F).sql.gz
15 2 * * * tar -czf $HOME/backups/storage-$(date +\%F).tar.gz -C /var/www/cog-audio/storage/app public
30 2 * * * find $HOME/backups -type f -mtime +14 -delete
```

(`mysqldump` reads the password from `~/.my.cnf`; see `RUNBOOK.md` section 2.)

Take one backup now and test the restore into a throwaway database:

```bash
mysqldump --single-transaction --no-tablespaces -u <db-user> -p <db-name> | gzip > ~/backups/db-launch.sql.gz
mysql -u root -p -e "CREATE DATABASE restore_test"
gunzip < ~/backups/db-launch.sql.gz | mysql -u root -p restore_test
mysql -u root -p -e "SELECT COUNT(*) FROM restore_test.users; DROP DATABASE restore_test;"
```

Copy `~/backups` off the server now and then.

### 11. Phone smoke test (real phone, mobile data)

1. `https://<your-domain>` loads, light and dark, no sideways scroll.
2. `http://<your-domain>` jumps to `https://`.
3. Submit a join application with your own second email. You (super-admin) get the email.
4. In `/admin` → Join applications → Review → Approve. The applicant gets the set-password email; set the password; you land on the login page with a "password set" message. Log in: you land on the member home.
5. Log out. Try wrong passwords for that email: after 5 tries in a minute you see "Too many tries. Please wait a minute and try again." (Setting the password counts as one try, so this can show on the 5th wrong password.)
6. Log in as the new member and open `/admin`: you are sent back to the member home.
7. Upload a gallery photo in `/admin` → Gallery. It shows on the homepage. On Laravel Cloud, redeploy once and check it is still there.
8. Open `/scan` on the phone: the camera asks for permission and scans a printed QR label.
9. Delete the test application, test member and test photo.

### 12. Lighthouse on the live site

Chrome on your computer → private window → `https://<your-domain>` → DevTools → Lighthouse → Mobile, then Desktop. Note the four scores in `PRODUCTION-CHECKLIST.md`. Also open `https://<your-domain>/sitemap.xml` and `/robots.txt`.

### 13. Replace the old Google Form

Everywhere the old Google Form link or QR code is used (Facebook page, posts, posters, print), replace it with:

```
https://<your-domain>/join
```

Make a new QR code for that link for print.

### 14. Last checks

- Remove the placeholder gallery items and team members in `/admin`, or replace them with real ones (with photo consent).
- Create the branch admins in `/admin` → Members (see `RUNBOOK.md` section 5).
- Tick the remaining owner items in `PRODUCTION-CHECKLIST.md`.

## How to roll back

If the live site breaks after a deploy:

```bash
cd /var/www/cog-audio
php artisan down
mysqldump --single-transaction --no-tablespaces -u <db-user> -p <db-name> | gzip > ~/backups/db-before-rollback.sql.gz
git log --oneline -5
git checkout <previous-good-commit>
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate:rollback --step=1 --force     # only if the bad release added migrations
php artisan optimize
php artisan queue:restart
php artisan up
```

If data looks wrong after the rollback, restore the last good backup (`RUNBOOK.md` section 3). Never run `migrate:fresh` on the live site.

On launch day itself (first deploy) there is nothing older to roll back to: put the site in maintenance (`php artisan down`), fix, then `php artisan up`. Keep the old Google Form link live until the phone smoke test passes.
