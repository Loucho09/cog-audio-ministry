# PRE-LAUNCH.md

Security gate to pass before the first deploy, and again before any big release.
Do these in order. Tick each box. Do not deploy with an open box unless you write down why.

Related: `LAUNCH-DAY.md` (ordered launch steps), `PRODUCTION-CHECKLIST.md`, `DEPLOY.md`, `SPENDING-LIMITS.md`.

## 1. Automated reviews

- [ ] Commit everything first: `git add -A && git commit -m "checkpoint: before pre-launch audit"`.
- [ ] Run `/security-review` in Claude Code on the release branch. Fix or note every finding.
- [ ] Run the full audit with the security-audit skill: ask Claude Code **"security audit this codebase"**.
  - Reports are written outside the repo, to `~/security-audit-skill/COG_AUDIO/run-N`. Keep it that way; never put reports in the repo.
  - The skill's validators need Node (`node --version`).
  - Fix confirmed findings in small, tested commits. Re-run if you changed auth, roles, branch scoping, or uploads.

## 2. Secrets

- [ ] `.env` is not in git: `git ls-files | grep -E '^\.env'` prints only `.env.example`.
- [ ] `.env.example` has placeholders only (no real passwords, keys, or tokens).
- [ ] Production `.env` has a fresh `APP_KEY` (`php artisan key:generate` on the server), a dedicated DB user (not `root`), and a Gmail App Password (not the account password).
- [ ] No `env()` calls outside `config/`: `grep -rn "env(" app routes resources/views` finds none (CSS `env(safe-area-inset-*)` is fine).

## 3. Production settings

- [ ] `APP_ENV=production` and `APP_DEBUG=false`. Check on the server: `php artisan about` shows Debug Mode OFF.
- [ ] HTTPS forced: the web server redirects `http` to `https` (`DEPLOY.md` §9). The app already makes `https` URLs and sends HSTS in production. Test: `curl -I http://<your-domain>` returns 301 to `https://`.
- [ ] `SESSION_SECURE_COOKIE=true`.
- [ ] `SEED_DEMO` unset or `false`. No demo accounts on production.

## 4. App checks

- [ ] CSRF on all forms: every `<form method="post">` in `resources/views` has `@csrf` (Filament forms are covered automatically).
  Quick check: `grep -rln "<form" resources/views | xargs grep -L "@csrf"` prints nothing that is a real POST form.
- [ ] Upload validation: gallery and team photo uploads accept only JPEG/PNG/WebP, max 4 MB, stored on the photo disk (`PHOTO_DISK`) (`GalleryImageResource`, `TeamMemberResource`). PHP `upload_max_filesize` is at least 4M.
- [ ] Rate limits in place for login, password reset, join form, and email-sending routes (table in `SPENDING-LIMITS.md`).
- [ ] A non-admin cannot reach `/admin`; a branch admin cannot see another branch's records (`php artisan test` covers this; also try it on a phone).
- [ ] `php artisan test` passes.

## 5. Legal pages

- [ ] Privacy Policy page (what member and applicant data is stored, who sees it, how to ask for deletion).
- [ ] Terms of Use page.
- [ ] Cookie notice (the site uses the session and CSRF cookies, plus browser localStorage for the theme choice and the unsent join-form draft; no tracking or ads, so a short section in the Privacy Policy may be enough. Confirm with the ministry).
- [ ] Footer links to these pages.

Status 2026-12-05: **these pages do not exist yet.** They are a new feature: write a spec in `brain/Features/` and get the owner's go-ahead before building. The wording must come from the ministry; do not invent it.

## 6. Costs

- [ ] Budget caps and alerts set for every paid service in `SPENDING-LIMITS.md`.
