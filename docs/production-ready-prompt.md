# Production-ready run: finish, harden and package v1 for launch

Read `CLAUDE.md`, then `brain/00-Index.md`, `brain/Roadmap.md`, `PRODUCTION-CHECKLIST.md`, `DEPLOY.md`, `RUNBOOK.md` and `brain/Reports/admin-restyle-v2.md`. Then do the work below, in order, until every code-side item is green.

**Goal:** a `release/v1` branch that I can merge into `main` and deploy without code changes. Everything Claude Code can do on this machine is finished. What only I can do (server, domain, mail account, real content) is written as a short, ordered launch list.

**Scope is fixed: no new features.** Everything in `brain/Tasks/Backlog.md` stays parked. Only finish, fix, harden and verify what already exists: homepage, join applications, accounts and roles, branches, duty roster and swaps, notifications and reminders, announcements, equipment QR loans and scanner, training records, reports, member home, admin panel. If you find a missing piece that blocks launch, fix it in the smallest way and log it. Anything bigger goes in the Backlog and the report.

---

## Mode

This run overrides the "wait for my approval / ask me first" steps in `CLAUDE.md` for this run only. Don't stop to ask. Make the safest reasonable choice, write it down in `brain/Decisions/` marked **NEEDS OWNER CONFIRMATION**, and keep going. Keep using subagents (`feature-lead` / `fullstack` / `backend-builder` / `frontend-builder` → `reviewer` → `brain-keeper`) and the loop **build → test → Pint → review → fix → commit**.

## Progress log (my phone gets this every 10 minutes)

I'm asleep. A watcher script (`scripts/progress-notify.ps1`) sends the end of `brain/Reports/release-v1-progress.md` to my phone every 10 minutes. Keep that file alive:

- **Create it first thing**, before Step 0. One line per update, newest at the bottom, in this format:
  `- 23:42 [Step 2.4 duties] fullstack: fixing swap claim race, tests 1890/1891 pass`
  Get the time with `date +%H:%M` (or `Get-Date -Format HH:mm`). Keep each line short and plain.
- **Add a line** when you start or finish a step or slice, after every commit, before and after a long command (full test suite, build, Lighthouse, MySQL migrate), and whenever something fails or you make a NEEDS OWNER CONFIRMATION decision.
- **Subagents too.** Every prompt you give a subagent must include: "Append a progress line to `brain/Reports/release-v1-progress.md` when you start, after each slice or commit, and at least every 10 minutes while you work (format `- HH:MM [step] <agent>: <what>`)."
- If you're blocked, write `BLOCKED: <reason>` as a line, then move on to the next step.
- **Create `brain/Reports/release-v1.md` only at the very end.** The watcher treats that file as "run finished".
- Never commit `scripts/progress-notify.ps1` (leave it untracked). The progress log itself may be committed with the brain.

## Hard safety rules (never break these)

1. **Never merge into `main`, never push to `main`, never force-push.** Push only `release/v1` and `feature/...` branches.
2. **Never touch my real local database.** No `migrate:fresh`, `db:wipe` or seeders against the `.env` database. For MySQL checks, create a separate database named `cog_audio_release_check` and point to it with environment variables on the command line only.
3. **Don't change `.env`.** You may update `.env.example`, with empty values for secrets.
4. **No new Composer or NPM packages.** Security updates of packages already installed are allowed (`composer update <vendor/package>` for an advisory). Log each one in `brain/Decisions/`.
5. **Schema changes only if a launch blocker needs one.** Additive only (new table or nullable column), never dropping or renaming. Log the reason.
6. **Don't push anything that fails.** If tests, Pint, the build or the reviewer still fail after 3 tries, leave it unpushed, write down exactly what failed, and move on to the next step.
7. If you run low on context, `/compact` and continue from the brain notes and the report file. **Don't stop early.**

---

## Step 0: tidy up the current branch

The current branch is `feature/admin-panel-restyle`. It already contains `feature/account-settings` and `feature/admin-dashboard-mix`. It is 34 commits ahead of `main` and has uncommitted changes.

1. Run `git status`. Delete the throwaway probe `tests/Feature/Admin/TmpProbeTest.php` (and any other `Tmp*`/probe files).
2. Finish the open reviewer fixes listed in `brain/Reports/admin-restyle-v2.md`. Make sure the uncommitted changes pass tests and Pint, then commit them on `feature/admin-panel-restyle`.
3. **The 13 pending owner decisions in `admin-restyle-v2.md`:** take the option the report recommends. If there is none, take the plainest and simplest option. List each one as NEEDS OWNER CONFIRMATION.
4. Check every other branch with `git rev-list --count main..<branch>`. Any branch with commits not in `main` goes in the report with its status. Don't merge any of them except the admin restyle stack.

## Step 1: build the release branch

1. `git checkout main && git checkout -b release/v1`
2. Merge `feature/admin-panel-restyle` into `release/v1` (`--no-ff`). Fix conflicts.
3. Run `composer install`, `npm ci`, `php artisan test`, `./vendor/bin/pint --test` and `npm run build`. Everything must be green before Step 2.

From now on, fix work goes on `release/v1` (or short `fix/...` branches merged into it).

## Step 2: make every core flow work end to end

For each flow, check that a feature test exists for the happy path **and** for an authorization or branch-scoping failure. Add any that are missing. Then run it in the browser with Playwright at 360px, 834px and 1440px, in light and dark mode. Save screenshots to `docs/release-v1/screens/`.

1. **Visitor:** homepage, every section, mobile menu, theme toggle, `.ics` and directions links, the join form (3 steps, honeypot, rate limit, duplicate-email message).
2. **Join to member:** the application emails the branch admins and the super-admin (queued). The admin approves it in Filament. The account is created and the set-password email is sent. The new member sets a password and lands on the member home.
3. **Login:** members land on their member home, admins land on `/admin`, and the admin's "view site" link works. Login and password reset are rate limited. Temporary password forces a change. A member is denied at `/admin`.
4. **Duties:** an admin assigns a duty. The member accepts, declines, or asks for cover. A swap or cover is claimed. The week board, copy week and undo toast work. Roster rules are enforced in the service classes.
5. **Notifications:** in-app and email for assignments, swaps and announcements. Reminders the day before and 2 hours before (`duty:send-reminders`). Scheduled announcements (`announcements:publish-due`). Pinned announcement at the top of the member home.
6. **Equipment:** QR labels print. Borrow and return by scanning (in-app scanner and phone camera). The admin "Return for them" works. Gear return reminders.
7. **Training records and reports:** `/admin/reports` loads, filters work, CSV downloads respect branch scope.
8. **Admin panel:** every list and form in `/admin` works for the super-admin and for a branch admin. A branch admin can't see or open another branch's records by changing the URL or ID, and can't assign roles.
9. **Account settings:** profile, password and theme sync.

Fix every bug you find. One commit per fix, with a test that would have caught it.

## Step 3: production hardening (code side)

Check each item, fix it if needed, and tick it off in the report:

- `composer audit` and `npm audit --omit=dev` are clean. Fix what can be fixed with security updates only; list the rest with the reason.
- `php artisan config:cache`, `route:cache`, `view:cache`, `event:cache` and `optimize` all succeed (no closure routes or `env()` calls outside `config/`). Clear them again afterwards.
- With `APP_ENV=production APP_DEBUG=false` (command-line env only), run: `/dev/kit` and any other `/dev/*` or debug route returns 404; no stack traces leak; branded 403, 404, 419, 500 and 503 pages work in light and dark mode.
- The seeder production guard works. Demo data never seeds in production. `php artisan ministry:create-super-admin` works on an empty database.
- MySQL 8: run `migrate:fresh --seed` against `cog_audio_release_check` (fresh and seeded) and the full test suite against SQLite. Run migrations a second time to confirm they're clean. Drop `cog_audio_release_check` at the end.
- Security headers, forced HTTPS, `TRUSTED_PROXIES` and `SESSION_SECURE_COOKIE` behave as `DEPLOY.md` says.
- Uploads accept only images, the size limit works, and gallery thumbnails generate (`gallery:thumbnails`).
- The `failed_jobs` table exists; `queue:work` and `queue:retry` work; `schedule:list` shows every scheduled command.
- `.env.example` lists every variable the code reads (`config/ministry.php` included), with secrets empty.
- `sitemap.xml` and `robots.txt` load; every public page has a title, a meta description and Open Graph tags.
- Accessibility: no axe violations (serious or critical) on the homepage, join form, login, member home and the main admin screens.
- **Lighthouse:** run it against the production build served with gzip (not `artisan serve`). Target 90+ on Performance, Accessibility, Best Practices and SEO, on mobile and desktop. If mobile performance is under 90, fix the biggest wins (images, fonts, JS loaded on first paint, the hero console). Don't remove features to hit the number; report the final scores.
- No secrets, `.env`, database dumps or large screenshots are tracked in git. Add `.playwright-mcp/` to `.gitignore`.
- Search for `TODO` / `FIXME`: list every one that is visible to visitors and confirm it is hidden behind config when the content is empty (vision/mission, address, Messenger, team list).

## Step 4: final gate

On `release/v1`, all of these must pass in one run: `php artisan test`, `./vendor/bin/pint --test`, `npm run build`, `composer audit`, and a full `reviewer` pass over `git diff main...release/v1`. Fix what the reviewer marks as must-fix. Then push `release/v1` (not `main`).

## Step 5: update the docs and the brain

- `PRODUCTION-CHECKLIST.md`: tick every code-side item that is now verified. Leave the owner items unticked.
- `DEPLOY.md` and `RUNBOOK.md`: correct anything that changed (commands, env variables, scheduled commands, build files).
- Create **`LAUNCH-DAY.md`**: my steps only, numbered in the exact order I do them on launch day, each with the command to copy. Hosting and server, domain and HTTPS, production `.env` (list every variable and what to put), Gmail App Password, `migrate --force`, `ministry:create-super-admin`, `storage:link`, `gallery:thumbnails`, queue worker (Supervisor), cron line, backups and one test restore, phone smoke test, Lighthouse on the live site, replacing the old Google Form link with `/join`. End with **"How to roll back"**.
- `brain/Roadmap.md`: Phase 7 = "code complete, release/v1 ready, owner launch steps pending". Update the "Current phase" line in `CLAUDE.md`.

## Final report (required, the last thing you do)

Create `brain/Reports/release-v1.md`. Keep it short and scannable:

1. **Ready to merge?** Yes or no, in one line, and the `release/v1` head commit hash.
2. **Branches:** what went into `release/v1`, and every other branch that still has commits not in `main` (with what to do with it).
3. **Fixed:** one line per fix, with its commit hash.
4. **Checks:** test count, Pint, build, `composer audit`, `npm audit`, MySQL migrate, Lighthouse scores (mobile and desktop), axe results.
5. **Not fixed / blocked:** exact error and the suggested fix.
6. **Decisions that need my OK** (the NEEDS OWNER CONFIRMATION list, including the 13 admin-restyle decisions).
7. **Content still missing** (vision/mission, address, Messenger, team list, photos, photo consent).
8. **Next:** "Review this report → merge `release/v1` into `main` → follow `LAUNCH-DAY.md`."

End your final chat message with the path to this report.
