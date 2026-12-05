# Full QA run: retest everything, fix every bug, make admin and member UI consistent

Read `CLAUDE.md`, `brain/00-Index.md`, `brain/Roadmap.md`, `brain/Glossary.md`, `design-system/cog-audio-ministry/MASTER.md` (plus `design-system/cog-audio-ministry/pages/`), `brain/Features/simple-ux.md`, `brain/Features/simple-ux-kit.md`, `brain/Reports/release-v1.md` and the reference designs in `docs/design/` (`member-dashboard-b`, `admin-dashboard`).

**Goal:** every feature for every role works fully, including the small things, and is tested deeply. Every bug found is fixed with a test. The member side and the admin side look and behave like one product that follows the programmed design system.

**Scope is fixed: no new features.** You may only:
- test,
- fix bugs,
- fill in missing states (empty, loading, error, success),
- make the UI/UX consistent and easier to use with the existing components and tokens.

Bigger ideas (new screens, new flows, redesigns) go in `brain/Tasks/Backlog.md` and in the report, not into code.

---

## Mode

I may be asleep or away. This run overrides the "wait for my approval / ask me first" steps in `CLAUDE.md`, for this run only. Don't stop to ask. Make the safest reasonable choice, log it in `brain/Decisions/` marked **NEEDS OWNER CONFIRMATION**, and keep going.

Use the subagents (`feature-lead`, `fullstack`, `backend-builder`, `frontend-builder`, `reviewer`, `brain-keeper`). Loop for every fix: **failing test → fix → test → Pint → commit**. Run `reviewer` after each feature area.

## Status in this chat + progress log (required)

- Post a short status line **in this chat at least every 10 minutes**, even one line, like `14:52 · QA 3.4 duties · 2 bugs fixed, tests running`.
- To make that possible:
  - launch subagents and long commands (full test suite, build, e2e sweep, Lighthouse) **in the background**;
  - after each step, run `date +%H:%M` (or `Get-Date -Format HH:mm`) and post a line if 10+ minutes have passed;
  - while you wait on a background job, check it about every 10 minutes and post a line each time.
- **Progress log:** also append every status line to `brain/Reports/qa-full-progress.md` (create it first thing). Format: `- HH:MM [step] <agent>: <what>`.
  - Add a line at every step start and finish, after every commit, and on every failure or NEEDS OWNER CONFIRMATION decision.
  - Every subagent prompt must include: "Append a progress line to `brain/Reports/qa-full-progress.md` when you start, after each fix or commit, and at least every 10 minutes."
- Create `brain/Reports/qa-full-check.md` **only at the very end**. My phone watcher treats that file as "run finished".

## Hard safety rules (never break these)

1. Never merge into `main`, never push to `main`, never force-push.
2. **Never touch my real local database.** No `migrate:fresh`, `db:wipe` or seeders against the `.env` database. Tests use the testing database. For browser testing, use a separate database such as `cog_audio_qa`, set with command-line env vars only, and seed it there.
3. Don't change `.env`. No new Composer/NPM packages.
4. Schema changes only to fix a real bug. Additive only (new table or nullable column), never dropping or renaming. Log the reason.
5. Never remove a feature or a screen. Never reverse a decision in `brain/Decisions/`. If a decision clashes with the design system, follow the decision and list the clash in the report.
6. Brand exceptions stay: the hero console colors and the Join us button rules in `CLAUDE.md` are intentional. Don't "fix" them.
7. Don't commit anything that fails. After 3 failed tries, log `BLOCKED: <reason>` and move on.
8. If you run low on context, `/compact` and continue from `brain/Reports/qa-full-progress.md`. **Don't stop early.**

---

## Step 0: make the folder safe to work in

1. Make sure no other Claude Code session is working in this folder. If files changed in the last 10 minutes and you didn't change them, wait 10 minutes and check again. Log it.
2. Run `git status`. The current branch may have uncommitted work from earlier features (for example `duty-response-alerts`, `live-notifications`). For each one:
   - read its spec in `brain/Features/`;
   - run the tests;
   - if the spec says it's done and the tests pass, commit it on its own feature branch with a clear message;
   - if it's unfinished, finish it to its spec first (same loop), then commit.
   - Never discard uncommitted work.
3. Create `qa/full-check` from the branch that now has all the latest committed work. All QA fixes go on `qa/full-check`.

## Step 1: build the feature inventory

Create `brain/Reports/qa-full/inventory.md`. This list is what "test everything, even the small things" means. Build it from the code, not from memory:

- `php artisan route:list` (every route, with its middleware and policy);
- every Filament resource, page, widget, action and filter;
- every Blade page and partial a user can reach;
- every Alpine component, modal, sheet, toast and dropdown;
- every notification (mail and in-app), job, scheduled command and artisan command;
- every form and every field with its validation rules.

Group them by feature: homepage, join, auth and accounts, account settings, roles and branches, member home, duties and roster, week board, swaps and covers, availability, notifications and bell, announcements and pins, duty response alerts, private messages, live notifications, equipment and scanner, training, reports, gallery, team, services, admin home and inbox, user management.

For each item, mark which roles can use it: visitor, member, branch-admin (own branch), branch-admin (other branch), super-admin.

## Step 2: baseline

Run these: `php artisan test`, `./vendor/bin/pint --test`, `npm run build`, `composer audit`, `npm audit --omit=dev`, and the e2e scripts in `tests/e2e/` (`release_sweep.py`, `release_flows.py`, `join_modal.py`, `auth_redirect.py`). Fix anything red before Step 3.

## Step 3: deep test every feature

Go feature by feature through the inventory, one feature per slice. For each feature, test and fix:

- **Happy path**, end to end in the browser (Playwright): 360px, 834px and 1440px, light and dark mode.
- **Every role**, from the permission matrix: allowed roles succeed, the others get 403 or 404.
  - Tamper with URLs and IDs, including another branch's record.
  - Check hidden buttons are also blocked on the server.
  - Check mass assignment can't change `role`, `branch_id` or `status`.
- **Input edges:**
  - empty, too long, special characters and Tagalog/ñ text, emoji;
  - HTML or script in text fields (must be escaped);
  - duplicate submissions and double-clicks;
  - invalid dates and past dates;
  - wrong file types and too-large uploads.
- **States:** empty state, loading state, validation errors shown next to the field, success message, nothing-found, and error state when the server fails.
- **Flow edges:** back button, page refresh mid-flow, session expired (419), logged out mid-action, two admins acting on the same thing (race), undo toasts.
- **Time:** Asia/Manila timezone. Test around midnight, the day before and 2 hours before a duty (`duty:send-reminders`), scheduled announcements (`announcements:publish-due`), week boundaries (Sunday to Monday) and the copy-week function. Use `travelTo()` in tests.
- **Notifications:** right people, right channel (mail and in-app), sent once (no duplicates), queued, correct links, correct wording, correct time shown. The bell count updates and marking as read works.
- **Phone:** tap targets 44px or more, no sideways scroll, the keyboard doesn't hide inputs, the bottom nav and More sheet work, and the equipment scanner works.

Every bug gets: a failing test (Pest, or e2e when it's purely visual or browser behavior), then the fix, then a commit `fix(<feature>): <what>`, then a progress line. Save before/after screenshots of visual bugs in `docs/qa-full/screens/` (local only; don't commit large images).

## Step 4: UI/UX consistency, admin and member as one product

**Source of truth, in this order:**
1. the brand rules in `CLAUDE.md`;
2. `brain/Decisions/`;
3. `design-system/cog-audio-ministry/MASTER.md` and `pages/`;
4. the Simple UX kit components in `resources/views/components` and the admin skin in `resources/css/filament/admin-skin.css`;
5. the reference designs in `docs/design/`.

First audit every member screen and every `/admin` screen against this checklist, and write the result as a table in `brain/Reports/qa-full/ui-audit.md`:

- **Same components** for the same job: buttons (primary, secondary, danger, row buttons), cards, inputs and labels, status pills, modals and sheets, dropdowns, toasts, empty states, skeletons and spinners, step trackers. Replace one-off copies with the shared component.
- **Tokens only:** no hardcoded hex colors, and one radius (`rounded-console`). The `t-label`/mono and font rules are followed. The same spacing rhythm everywhere. Dark mode is navy, never pure black or white.
- **Same wording:** follow `brain/Glossary.md` and the English/Tagalog strings in `lang/`. The same action has the same name everywhere (for example "I can't", "Review", "Open"). Messages are warm and simple.
- **Same layout patterns:** page header, back/return links, list → detail → edit flow, filters, phone bottom nav and More sheet, and how a pinned announcement shows.
- **Usability:** clear focus states, keyboard access, labels on every input, readable contrast in both themes, the primary action is obvious, a confirm step before destructive actions, and a clear message after each action.

Then fix the gaps in small slices (5 files or fewer each), member side and admin side. Reuse existing components; don't invent new styles. If something really needs a new design, it goes in the Backlog with a short note. Take screenshots before and after (360px and 1440px, light and dark).

## Step 5: full regression

Run these on `qa/full-check`:
- the full `php artisan test`, Pint, the build and both audits;
- every e2e script (update `release_sweep.py` so it covers every page in the inventory, for all 4 roles × 3 sizes × 2 themes);
- axe (0 serious or critical);
- Lighthouse on the homepage, member home and admin home (report the scores);
- a full `reviewer` pass over `git diff <start branch>...qa/full-check`. Fix all must-fix items.

## Step 6: brain and final report

- `brain-keeper`: update the feature specs that changed, the decisions, the Roadmap and `brain/Tasks/Backlog.md`.
- Create `brain/Reports/qa-full-check.md` (the last thing you do):
  1. **Verdict:** is every feature fully working? Yes/no in one line. Branch name and head commit.
  2. **Step 0:** what uncommitted work you found and what you did with it.
  3. **Bugs found and fixed:** a table with feature, bug, severity (high/medium/low), commit.
  4. **UI/UX changes:** member side and admin side, one line each, with the screenshot paths.
  5. **Checks:** test count, e2e results, axe, Lighthouse, audits.
  6. **Not fixed / BLOCKED:** the exact error and the suggested fix.
  7. **Decisions that need my OK** (the NEEDS OWNER CONFIRMATION list).
  8. **Backlog ideas** you found (not built).
  9. **Next:** what I should check in the browser first, in order.

End your final chat message with the path to this report.
