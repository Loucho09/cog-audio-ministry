# Account settings: migration plan
Date: 2026-12-03
Status: accepted ("as you recommend", owner pre-approval for the overnight run)
Related: [[account-settings]], [[account-settings-interface]]

One new migration `2026_12_03_200000_add_settings_to_users_table`, new columns only:
- `users.locale` string(5), default `en`.
- `users.theme` string(10), default `system`.
- `users.notification_prefs` json, nullable (null = every email type on).

No existing rows are changed (defaults fill them). `down()` drops the three columns. Run with `php artisan migrate` (never `migrate:fresh` on real data). Casts: `notification_prefs` → array. The columns are not mass-assignable; only `AccountSettings` writes them.
