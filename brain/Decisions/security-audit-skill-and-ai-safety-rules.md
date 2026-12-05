# Security audit skill and AI safety rules (2026-12-05)

Status: done on branch `chore/ai-safety-rules` (not merged). Related: [[laravel-security-patch-2026-12-04]], [[release-v1]], [[Roadmap]].

Why: the app is about to go live and most code is written with AI help. We need a repeatable security gate before deploy and simple rules that stop AI-assisted edits from leaking secrets or making large unplanned changes.

Decisions:
- Cloudflare `security-audit` skill installed at project level in `.claude/skills/security-audit/`, recorded in `skills-lock.json`. Tracked in git through a `.gitignore` exception. Audit reports go outside the repo to `~/security-audit-skill/COG_AUDIO/run-N` (skill default, kept on purpose).
- Installer showed a Snyk "Medium risk" warning; Gen and Socket said safe. Re-check the skill before each deploy.
- No Composer or NPM package added to the app.
- `.gitignore`: ignores `.env.*` (keeps `.env.example`) and DB dumps and local DBs (`*.sql`, `*.sql.gz`, `*.dump`, `*.sqlite`, `*.sqlite3`, `*.bak`).
- `CLAUDE.md` gets a "Safety rules (AI-assisted coding)" section: plan first for multi-file changes, checkpoint commits, no secrets in code (`env()` only in `config/`), stop after a fix fails twice, run the security-audit skill before deploy, paid services listed in `SPENDING-LIMITS.md`.
- Repo docs (not vault notes): `SPENDING-LIMITS.md` (paid services, where to set caps, app rate-limit table) and `PRE-LAUNCH.md` (security gate: `/security-review`, security-audit skill, secrets, `APP_DEBUG`, HTTPS, CSRF, uploads, legal pages, costs).

Checks run (2026-12-05):
- Secret scan: no keys hardcoded; git history clean (only `.env.example` ever committed). No keys to rotate.
- Access control: routes behind auth, checks in services and policies, `$fillable` everywhere, raw SQL bound, `APP_DEBUG` defaults to false.
- Fix: `throttle:30,1` added to POST `notifications.read`, `notifications.read-all`, and the site-preview start and exit routes. Test: `tests/Feature/Launch/WriteRouteThrottleTest.php`.

Open: no Privacy Policy, Terms or cookie notice pages yet. See [[Backlog]] (pre-launch item, needs ministry wording and a spec).
