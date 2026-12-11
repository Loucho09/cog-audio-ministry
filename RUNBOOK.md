# RUNBOOK.md

Day-to-day jobs for the live site. Paths assume the app is in `/var/www/cog-audio`. Change them to match the server. Replace `<your-domain>` with the real domain.

## 1. Deploy an update

1. Back up first (section 2).
2. Run:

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

3. Open the site and check the homepage and `/admin`.

If something breaks, see "Rollback" in `DEPLOY.md`.

## 2. Back up

Back up two things: the database and the uploaded photos (`storage/app/public`).

If `PHOTO_DISK` is a bucket (Laravel Cloud), the photos are in the bucket, not in `storage/app/public`: download a copy of the bucket instead of using the `tar` commands below.

### Database

```bash
mkdir -p ~/backups
mysqldump --single-transaction --no-tablespaces -u <db-user> -p <db-name> | gzip > ~/backups/db-$(date +%F).sql.gz
```

### Uploaded files

```bash
tar -czf ~/backups/storage-$(date +%F).tar.gz -C /var/www/cog-audio/storage/app public
```

### Also keep safe

- A copy of `.env` (it holds `APP_KEY`). Store it somewhere private, not in git.

### Schedule it

Daily at 2:00 AM, keep 14 days. Put the password in `~/.my.cnf` (`[client]` with `user` and `password`, `chmod 600`) so cron does not need it on the command line.

```cron
0 2 * * * mysqldump --single-transaction --no-tablespaces <db-name> | gzip > $HOME/backups/db-$(date +\%F).sql.gz
15 2 * * * tar -czf $HOME/backups/storage-$(date +\%F).tar.gz -C /var/www/cog-audio/storage/app public
30 2 * * * find $HOME/backups -type f -mtime +14 -delete
```

Copy the backups off the server now and then (another computer or cloud drive). A backup on the same server is lost if the server is lost.

## 3. Restore

1. Put the site in maintenance: `php artisan down`.
2. Restore the database:

   ```bash
   gunzip < ~/backups/db-YYYY-MM-DD.sql.gz | mysql -u <db-user> -p <db-name>
   ```

3. Restore the photos:

   ```bash
   tar -xzf ~/backups/storage-YYYY-MM-DD.tar.gz -C /var/www/cog-audio/storage/app
   ```

4. Fix permissions, link storage, rebuild caches:

   ```bash
   sudo chown -R www-data:www-data storage bootstrap/cache
   php artisan storage:link
   php artisan optimize:clear
   php artisan optimize
   php artisan queue:restart
   php artisan up
   ```

5. Test by logging in and opening the gallery.

Practise a restore on a spare database once, before you need it.

## 4. Add a branch

No code change is needed.

1. Log in at `https://<your-domain>/admin` as super-admin.
2. Open **Branches** and create a new one. Fill name and slug. Address and contact are optional.
3. Add an admin for it (section 5).
4. The new branch appears in the join form for applicants.

Limit: each branch can have 1 branch admin. COG Dasma can have 2. Change this in `config/ministry.php` under `branch_admin_limit` (`default`, and per-slug entries under `branches`). Then deploy (section 1).

Optional: set a nicer label on the join form in `config/ministry.php` under `join_branch_labels`.

## 5. Add a branch admin

Only the super-admin can assign roles.

1. Make sure the person has a member account (approve their join application, or create the user in Filament).
2. In `/admin`, open the user and set their role to `branch-admin` and their branch.
3. If you see a limit error, the branch already has the maximum number of admins. Remove one first, or raise the limit (section 4).
4. Ask them to log in and check they only see their own branch.

## 6. Reset a member password

Easiest: ask the member to use "Forgot your password?" on the login page. A reset email is sent.

If email is not working, or they cannot receive it:

```bash
php artisan tinker
```

```php
$u = App\Models\User::where('email', 'member@example.com')->first();
$u->password = Illuminate\Support\Facades\Hash::make('a-temporary-password-10+');
$u->save();
```

Tell them to change it after they log in. Do not share passwords in public chats.

To create a new super-admin: `php artisan ministry:create-super-admin`.

## 7. Emails stopped

Most likely the queue worker stopped. Emails wait in the queue until it runs.

1. Check the worker:

   ```bash
   sudo supervisorctl status
   ```

   Restart it if it is not running:

   ```bash
   sudo supervisorctl restart cog-audio-worker:*
   ```

   On shared hosting, check that the worker cron line is still there.

2. Look for failed jobs:

   ```bash
   php artisan queue:failed
   php artisan queue:retry all
   ```

3. Read the log for mail errors: `storage/logs/laravel.log`.
4. Check `.env`: `MAIL_MAILER=smtp`, host, port, username, and the Gmail App Password. App Passwords stop working if the Google account password changes or 2-step verification is turned off. Create a new one if so.
5. After changing `.env`: `php artisan optimize` and `php artisan queue:restart`.

If duty reminders or scheduled announcements also stopped, check the scheduler cron line (`php artisan schedule:list`, and `crontab -l`).

## 8. Clear caches

```bash
php artisan optimize:clear   # clears config, route, view and app caches
php artisan optimize         # rebuilds them
```

Run these after any `.env` or config change. If pages look stale after a deploy, also clear the browser cache, and run `npm run build` again.

Single caches if needed: `php artisan config:clear`, `php artisan route:clear`, `php artisan view:clear`, `php artisan cache:clear`.

## 9. Quick checks

```bash
php artisan about              # environment and cache status
php artisan schedule:list      # scheduled jobs
php artisan queue:failed       # failed jobs
tail -n 50 storage/logs/laravel.log
```

## 10. Missing gallery thumbnails

```bash
php artisan gallery:thumbnails
```

Needs the PHP `gd` extension. Check with `php -m`.
