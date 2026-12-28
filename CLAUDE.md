# Audio Ministry Web App

Web app for the Audio department of Church Of God Audio Ministry.
Goal: take this project from first commit to a live, maintained production site.

**Current phase:** 7 (Production launch): code complete, `release/v1` ready (2026-12-04; report `brain/Reports/release-v1.md`): main + admin dashboard mix, account settings and admin restyle, plus branded error pages, Laravel security patch, axe fixes, hero perf fix, MySQL 8 migrate check, `LAUNCH-DAY.md`. Owner launch steps pending (follow `LAUNCH-DAY.md`): merge `release/v1` into `main`, server, domain + HTTPS, production `.env`, mail, queue worker, cron, backups, super-admin, phone smoke test, Lighthouse on production. Phase 6 (Equipment, training, reports) done 2026-12-01.

**Stack:** PHP 8.4.1+, Laravel (latest stable), MySQL 8, Blade, Tailwind CSS, Alpine.js, Filament (admin panel), Spatie Laravel Permission (roles), Laravel Breeze Blade (auth), Pest (tests), Pint, Laravel Mail + queue (notifications), scheduler (reminders), GSAP + Lenis + three.js (homepage motion and 3D hero only). No Livewire/Inertia/React/Vue (outside Filament's internals), no Postgres/Supabase or extra services.
**Dev environment:** VS Code + Claude Code. Notes live in `brain/` (Obsidian vault).

## Who it serves
- **Visitors:** public pages only: homepage, learn about the ministry, submit a join application.
- **Members:** every Audio Ministry member has an account; they see their own duties, schedules, events, and announcements.
- **Branch admins:** manage their own branch's members, services, gallery, team, duties, announcements, and approve join applications; cannot assign roles. 1 per branch, 2 for COG Dasma (limit in `config/ministry.php`).
- **Super-admin:** the project owner; creates branches and assigns branch admins.

## Branches and roles (multi-branch from the start)
- Main branch: COG Dasma (Marilag Subdivision, Dasmariñas, `is_main = true`). Other branches: Trece, Silang, Jabez. Marilag is Dasma's subdivision, not a branch. Store them in a `branches` table (name, slug, address and contact fields nullable, is_main) so more can be added without code changes.
- Roles (Spatie): `super-admin` (all branches; only role that can assign roles), `branch-admin` (admin for ONE branch, no role assignment; the old `branch-head` role was removed 2026-11-26, see `brain/Decisions/remove-branch-head-decision.md`), `member` (default for approved accounts). Not logged in = visitor.
- Roles are assigned to accounts, never hardcoded to a person. Members can never change their own role.
- Every branch-scoped record (members, events, services, join applications, duty assignments) has a `branch_id`. Enforce scoping in Policies and query scopes (and Filament resources), never only in the UI. Write tests for it. (Spatie "teams" is not used for now; see `brain/Decisions/`.)
- Join applications: the applicant picks a branch; that branch's branch-admins, plus the super-admin, get a queued email.
- Member accounts are created by approval only (no open signup). Approving an application creates the account and sends a set-password email.
- `/admin` (Filament) is only for users with an admin role.

## Brand and content
- Name: "COG Audio Ministry", subheader "Dasmariñas". Logo: official Facebook logo at `public/images/logo.png` (do not redraw; show a text placeholder until the file exists).
- Design concept (2026-11-27, see `brain/Decisions/homepage-console-brand.md`): "pro audio console at night, but clean". Console vocabulary (mono `CH 01 — About` labels, hairlines, dB ticks, mono readouts), editorial asymmetric layouts, flat cards with 1px borders, one radius `rounded-console` (6px), no gradients/glows/glass/emoji, never generic marketing copy.
- Colors are Tailwind theme tokens, not hardcoded hex: `background` #F8FAFC, `surface` #FFFFFF, `text` #0F172A, `primary` #0284C7, `signal` #0EA5E9 (LED accent only: active/live/next states; dark #38BDF8), `console` #0F172A (dark hero and bands). Blue is used sparingly. Dark mode is navy #0B1120 with headings #E2E8F0, never pure black or white (changed 2026-11-29, see `brain/Decisions/dark-palette-navy.md`); values live in `resources/css/app.css`. `accent`/`accent-text` (red) stay defined for non-homepage pages only; never on the homepage. Text and overlays on photos or the console band may use `white`/`black`.
- Scoped brand exception (2026-11-27, HERO and hero JOIN US BUTTON only, see `brain/Decisions/hero-join-brand-exception.md`): one subtle red and one blue light on the 3D desk chassis, red in the hero streaks; glow only on the Join us running border light and the desk's screens/LEDs; no green (tooltip dot is `signal`). Everywhere else the rules above stay unchanged.
- Hero console colors (2026-11-29, owner brief "Homepage full improvement", see `brain/Features/homepage-full-improvement.md`): blue meters with a red peak segment; red only for LIVE badges/dots, MUTE keys and the desk light. No green, no amber. The LIVE badge red (#B91C1C light, #FECACA dark) may appear wherever the live/next-service state is shown on the homepage. Hero console is light silver in light mode, black anodized in dark mode. Exception (2026-11-29, controllable console, see `brain/Decisions/console-hero-color-exception.md`): inside the hero console only, amber is allowed for SOLO keys and the scene "edited" dot, and red for CLIP dots, the MAIN fader cap and the FEEDBACK warning. Still no green.
- Homepage immersive 3D exception (2026-12-08, owner approved, HOMEPAGE `/` AND `/login` ONLY, see `brain/Decisions/homepage-immersive-3d.md`): the homepage follows `docs/design/homepage-immersive/3d.html` (three.js particle scene with a cross of light, scripture verses, frosted panels, pill buttons). Palette changed 2026-12-09 from cream/gold to Clean Minimalist Light (see `brain/Decisions/clean-platinum-theme.md`, target `docs/design/clean-light/`): Platinum `#E4E8ED` background, `#F3F5F8` panels, blue accent (`#0284C7` large text/borders/focus/scene, `#0369A1` small text and links, `#0EA5E9` second blue), navy dark mode (`#0B1120`, text `#E2E8F0`, accent `#38BDF8`). No gold, amber or green. Extended to `/login` on 2026-12-09 (`docs/design/login-immersive/login.html`, lazy 2D dust canvas instead of three.js, see `brain/Decisions/login-immersive-exception.md`). The console rules above still apply to every other page, including the other auth pages.
- Light and dark mode: navbar toggle, defaults to the device setting. New public UI must work in both themes.
- Fonts: Schibsted Grotesk (`font-sans`) for all text, JetBrains Mono (`font-mono`, `.t-label`) for labels, times, and data. Self-hosted woff2 in `public/fonts/ministry` with preloads (moved off Bunny 2026-11-29 for performance). No script font, except the hero wordmark (2026-11-29, see `brain/Decisions/hero-wordmark-fonts.md`): "COG" in Montserrat 800 (`font-logo`), "Audio" in Allison (`font-script`), nowhere else. Fluid type classes `.t-display`, `.t-h2`, `.t-lead`. Mobile-first.
- Homepage sections use the shared components `x-section`, `x-section-heading`, `x-card`, `x-button`, `x-tabler-icon` (same container and `py-24 lg:py-32` rhythm everywhere). Motion: GSAP + ScrollTrigger + Lenis (desktop only), one signature entrance per section, reduced motion respected; 3D hero (three.js) on capable desktops and tablets, and on phones only if they pass the capability check; poster image first, otherwise, and always with reduced motion (see `brain/Decisions/3d-on-tablets-and-phones.md`).
- Copy: English, warm, simple, respectful, Tagalog-friendly tone.
- Contacts and flags live in `config/ministry.php`, never hardcoded in views. Service schedule is seeded into the `services` table and managed in Filament.
- Gallery images and team members are stored in the database and managed in Filament. Placeholder images until real photos are added.
- "Meet the Team" (section and links) shows automatically when at least one team member is featured and published (full-time first); otherwise it is hidden. There is no flag (`App\Support\HomepageTeam`).
- Homepage sections are Blade components. Contact section shows a map only when the address is filled in.
- Full details in `brain/Project-Brief.md`. Use TODO placeholders for pending content (vision/mission, team list, Messenger link, address, photos). Never invent names, phone numbers, or church facts.

## Second brain (read this first)
- Before any task, read `brain/00-Index.md`, then only the notes relevant to the task.
- `brain/Roadmap.md` = phases and status. `brain/Features/` = one spec per feature. `brain/Decisions/` = why we chose things. `brain/Tasks/Backlog.md` = parked ideas.
- Use [[wikilinks]]. Never delete notes; mark them obsolete.
- After finishing work, update the brain (delegate to `brain-keeper`), then commit those brain notes on their own (`docs(brain): …`) once tests and Pint pass.

## Safety rules (AI-assisted coding)
- **Plan first:** For any change touching more than one file, propose a plan first and wait for my approval.
- **Save points:** Before any big change, remind me to commit, or offer: `git add -A && git commit -m 'checkpoint: before <change>'`.
- **Secrets:** Never write real secrets into code. Always use `.env` (read through `config()`; call `env()` only inside `config/` files). `.env.example` holds placeholders only.
- **Stop the fix loop:** If a fix fails twice in a row, stop. Explain the cause, show the diff, and suggest rewinding to the last commit or starting a fresh session.
- **Audit before deploy:** Before any deploy, remind me to run the security-audit skill (`.claude/skills/security-audit`, "security audit this codebase"; reports go to `~/security-audit-skill/COG_AUDIO/run-N`, never inside the repo) and to follow `PRE-LAUNCH.md`.
- **Paid services:** Budget caps and alerts are listed in `SPENDING-LIMITS.md`. Any route that sends mail or calls a paid API needs throttle middleware.

## Security rules (accounts)
Recovery email feature (2026-12-09, see `brain/Features/recovery-email.md`). All account-security logic lives in `App\Services\AccountSecurity`; controllers, middleware and Filament only call it.
- **Secure your account gate:** `EnsurePasswordChanged` blocks every route (web + Filament) while `AccountSecurity::nextStep()` is not null: a temporary password must be replaced (min 10, mixed case, numbers, uncompromised), admins must verify a recovery email before `/admin`, members may skip the recovery step once. Break-glass for admins only: `php artisan ministry:recovery-grace <email> --hours=N` (console only, 1-72 h, cached, logged as `recovery_email.grace_granted`). Only setup routes, the verify link, logout, sitemap and robots stay open.
- **Recovery email:** never equal to any user's sign-in email, unique, verified by a signed 60-minute link before it is used. The old verified one stays active until the new one is verified. Adding, changing or clearing it always emails the sign-in address. Changing it in `/settings` needs the current password.
- **Password reset:** goes to the sign-in email and the verified recovery email only, never to an unverified one. Same message whether the account exists or not; 3 requests per hour per email.
- **Recovery columns** (`recovery_email`, `recovery_email_verified_at`, `pending_recovery_email`, `recovery_email_skipped_at`, `must_change_password`) are never mass assignable; set them only through `AccountSecurity` (`forceFill`).
- **Admin support:** super-admin can clear any user's recovery email; branch-admin only for plain members of their own branch (`UserPolicy::clearRecoveryEmail`). Every security action is written to `security_events` with emails masked.
- **Mail-sending security routes** (resend, change, skip, forgot password) are throttled with named limiters, and over-limit answers never reveal whether an account exists.
- **Production mail must work before deploy:** admins cannot reach `/admin` without a verified recovery email. Keep the queue worker running.

## Roadmap: from start to production
Work one phase at a time. Do not start a phase until the previous one is marked done in `brain/Roadmap.md`.

1. **Setup and homepage:** scaffold Laravel + packages, layout and theme tokens, homepage sections (hero, about, what we do, meet the team when someone is featured, upcoming services, gallery, join us, contact, footer), services, gallery and team models + seeders (FAQ was later removed; see `brain/Decisions/faq-removed.md`), mobile check at 360px.
2. **Member accounts and roles:** Breeze login, approval-only accounts, Spatie roles (incl. `branch-admin`), branches, seeders, rate-limited login and password reset, tests for role escalation, cross-branch access, mass assignment, and "branch admins cannot assign roles".
3. **Join applications:** public form with honeypot and rate limiting, pending/approved/rejected status, queued email to branch-admins + super-admin, Filament approve/reject with branch and status filters, approval creates account + set-password email, tests.
4. **Duty roster:** events, duty assignments and swaps with rules in service classes (rule tests written first), Filament roster, member dashboard with accept/decline/swap, tests.
5. **Notifications and reminders:** in-app + email for assignments, swaps, announcements; reminders the day before and 2 hours before each duty; tests.
6. **Equipment, training, reports:** plan in detail only when reached. Do not build earlier.
7. **Production launch:** accessibility/SEO/sitemap/performance pass (Lighthouse 90+), `DEPLOY.md`, `PRODUCTION-CHECKLIST.md`, checklist below.

(Phases 2 and 3 were swapped from the original brief so roles exist before the application approval screens. See `brain/Decisions/`.)

Details for each phase belong in `brain/Roadmap.md` and `brain/Features/`, not in this file.

## Subagents (`.claude/agents/`)
Delegate instead of doing everything in the main conversation. This keeps context small.
- `frontend-builder`: Blade, Tailwind, Alpine UI. Never touches migrations, models, or auth.
- `backend-builder`: migrations, models, auth, roles, schedules, notifications, tests.
- `fullstack`: features that span both front end and back end, built in slices; use when unsure which builder fits.
- `feature-lead`: default for new features and UI/UX redesigns. Designs first (phone, tablet, PC, light + dark), proposes the interface, then builds in tested slices. Stronger than `fullstack`.
- `reviewer`: read-only review of recent changes (bugs, security, Laravel conventions).
- `brain-keeper`: edits only `brain/`.
- `researcher`: read-only; finds facts in our code, brain notes and library docs before building.
- `tester`: runs Pest, Pint, build, JS and browser checks; writes tests only, never app code.
- `deployer`: read-only pre-deploy gate, Laravel Cloud release steps for the owner, after-deploy smoke test. Never merges or pushes `main`.

Standard loop for every feature: **research → build → test → review → fix → record in brain → deploy**. Team guide, plugins and install steps: `docs/agent-team.md`.

## Coding conventions
- Follow Laravel conventions: Form Requests for validation, Policies/Gates for authorization, Eloquent relationships, resource controllers, named routes.
- Never trust input: validate server-side, escape output, use CSRF (default in Blade forms), no raw SQL with user input.
- Mass assignment: always define `$fillable`.
- Keep controllers thin; move logic to Actions/Services when it grows.
- Write at least one feature test per feature (happy path + authorization failure).
- **No "Generated by Claude Code" line** (owner rule, 2026-12-28): never put it, or a co-author credit, in commits or pull request titles and descriptions. Cloud sessions add it to descriptions by themselves; `.github/workflows/pr-description.yml` removes it. After opening or editing a pull request, check that it is gone. Do not delete that workflow.
- Small, focused commits with clear messages. One feature per branch (`feature/<name>`). Run `php artisan test` and `./vendor/bin/pint` before every commit; fix failures first.
- Semantic HTML, alt text on images, meta title/description per page.
- Team and gallery photos go on the photo disk (`App\Support\PhotoDisk`, `PHOTO_DISK`, default `public` = `storage/app/public` with `php artisan storage:link`; a public bucket on Laravel Cloud). Never use a server path for them. No secrets in the repo; `.env.example` has empty values.
- Seeders must give a working demo with `php artisan migrate:fresh --seed` (fake members, events, duties, applications).
- No new Composer/NPM packages without asking and noting the reason in `brain/Decisions/`.

## Architecture & Module Design (every feature until production)
Use the `codebase-design` skill vocabulary (module, interface, seam, adapter). The homepage stays as plain Blade views; these rules apply to app features.

1. **Deep modules.** Each major feature is one module: a small interface (a few public methods) with the complex logic hidden inside. Controllers, Alpine components, Blade views and Filament resources only call that interface. They never contain business logic.
2. **Interface first, then wait.** Before coding a new feature or a change to a module, propose the interface: public methods, parameters, return values, error cases (exceptions or result types), and where the seam goes. Wait for the owner's approval before implementing.
3. **Modules** (already built in phases 2–5; design or deepen each one the next time we change it, not all at once):
   - **Member accounts & roles:** `member`, `branch-admin`, `super-admin` (Audio Head).
   - **Duty schedules:** assign, swap, conflict checks, "my schedule". Services: Tue 7PM Revival Night, Wed 7PM Salvation Night, Sat 5:30PM Empowered Night, Sunday services 5:30AM–7:30PM (seeded in `services`, managed in Filament).
   - **Branch scoping:** branches COG Dasma (incl. Marilag), Trece, Silang, Jabez. One central place decides which records an admin can see. No `where('branch_id', ...)` checks scattered through controllers, views or resources.
   - **Join applications & notifications:** visitor applies; the branch's admins and the super-admin are notified. The channel (email now, maybe Messenger/SMS later) is a swappable adapter.
4. **Inject dependencies.** Pass dependencies in (constructor injection or the Laravel container); never `new` them inside a module. External services (mail, SMS, Messenger) sit behind an interface so tests can use a fake.
5. **Test the interface.** Pest feature tests call each module's public interface only, not its internals. Tests must still pass after an internal refactor.
6. **No speculative seams.** Add an interface only when something really varies across it (e.g. a real adapter plus a test fake). No extra layers "just in case."
7. **Read narrowly.** For a new feature, read only this section and that feature's module. Keep each module self-contained so a change stays in one place.
8. **No "Design It Twice".** Don't use the skill's parallel sub-agent process unless the owner asks for it.

## Definition of done (every feature)
- [ ] Matches its spec in `brain/Features/`
- [ ] Works on mobile and desktop
- [ ] Validation and authorization in place
- [ ] Tests pass (`php artisan test`)
- [ ] `reviewer` run and issues addressed
- [ ] Brain updated (spec status, decision notes, Roadmap)

## Production checklist (Phase 7, before going live)
1. `APP_ENV=production`, `APP_DEBUG=false`, a fresh `APP_KEY`. Never commit `.env`; keep `.env.example`.
2. HTTPS on the domain. Force HTTPS redirects.
3. Production MySQL: take a backup first, then run migrations.
4. Mail provider configured and a test email sent.
5. Queue worker running (supervisor or hosting equivalent).
6. Scheduler cron entry: `* * * * * php artisan schedule:run`.
7. Remove seeded fake data; keep only the super-admin account, created manually.
8. Run `php artisan optimize`; check storage and cache permissions.
9. Security review by the owner: roles, branch scoping, file uploads, login rate limiting.
10. Smoke test on a phone: homepage, apply form, login, member dashboard; confirm a non-admin cannot reach `/admin`.
11. Short runbook: how to deploy, back up, and add a branch.

## Adding a new feature (anti-overwhelm protocol)
When the user asks for something new, mid-project or after launch, follow these steps in order. Do not jump straight to code.

1. **Pause and restate.** In 2-3 sentences, say what you understood. Ask at most 3 clarifying questions if truly needed.
2. **Check the fit.** Read `brain/Roadmap.md`. Say which phase it belongs to and whether it blocks or is blocked by anything.
3. **Write a mini spec** in `brain/Features/<feature-name>.md`: goal, who uses it, screens/routes, data changes, permissions, out of scope.
4. **Slice it.** Break it into small tasks, each touching about 5 files or fewer and finishable in one sitting. List them in `brain/Tasks/`.
5. **Get a go-ahead** on the plan before large changes.
6. **Build one slice at a time** with the right subagent. Finish and test each slice before the next; leave it uncommitted so the owner can check the diff, and commit only when the owner says "commit" or at feature end.
7. **Review and record** with `reviewer` and `brain-keeper`.

Rules that prevent overload:
- **One feature at a time.** If the user adds more ideas while one is in progress, park them in `brain/Tasks/Backlog.md` and keep going.
- **Scope stays fixed.** If the work grows beyond the spec, stop and ask. Do not silently expand it.
- **No drive-by refactors.** Only change files the current slice needs. Mention other issues in the Backlog instead of fixing them.
- **Read narrowly.** Open only the files you need. Never scan `vendor/`, `node_modules/`, `storage/`, or build output.
- **Keep context fresh.** Suggest `/compact` or `/clear` between features, and re-read `CLAUDE.md` and the feature spec when starting.
- **Big features get phases.** If a feature needs more than about 5 slices, propose splitting it into v1 (smallest useful version) and v2.
- **Ask before:** changing the database schema in ways that affect existing data, adding packages, touching auth/roles, or deleting anything.

## Feature spec template (`brain/Features/<name>.md`)
```
# <Feature name>
Status: planned | in progress | done
Phase: <number>
Goal:
Users: visitor | member | branch-admin | super-admin
Screens / routes:
Data changes (tables, columns):
Permissions:
Out of scope:
Tasks: [[link to tasks]]
Notes / decisions: [[link]]
```

## Useful commands
- `php artisan serve` / `npm run dev`: run locally
- `php artisan migrate:fresh --seed`: reset local database
- `php artisan test`: run tests
- `./vendor/bin/pint`: format PHP code

## Communication style
- Explain steps simply, one small step at a time. The owner is a developer but may be new to Claude Code workflows.
- Before building a feature, state the plan in 3-5 bullets and wait for confirmation.
- Explain new Laravel concepts (e.g. Policies, Filament resources, queues) briefly the first time they appear.
- At the end of each phase: say what was built, how to check it in the browser, and which TODO placeholders remain. Update the "Current phase" line at the top of this file.
- During long work (full test suite, subagents, multi-slice runs), post a short progress update about every 30 minutes and when it finishes, without being asked.
- When unsure about a ministry decision (admin names, content, approvals), ask the owner instead of guessing.
