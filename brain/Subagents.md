# Subagents

Workflow: standard loop for every feature is **research → build → test → review → fix → record in brain → deploy** (updated 2026-12-17). Guide and plugin install steps: `docs/agent-team.md`.

## Agents

- **frontend-builder:** Blade templates, Tailwind CSS, Alpine.js UI. Never touches migrations, models, or auth.
- **backend-builder:** migrations, models, auth, roles, schedules, notifications, tests.
- **fullstack:** full features end-to-end when a task touches both frontend and backend, or when it's unclear which agent to use. Builds in slices (backend first, then frontend), asks for a go-ahead on large tasks, scopes queries/Policies by branch_id, writes feature tests, asks before schema changes or adding packages. Added 2026-11-23; see [[fullstack-subagent-added]].
- **reviewer:** read-only review of recent changes (bugs, security, Laravel conventions).
- **brain-keeper:** edits only `brain/` to record decisions, specs, status, tasks.
- **feature-lead:** default for new features and redesigns (design first, then tested slices). See [[feature-lead-default]].
- **researcher** (2026-12-17): read-only; brain notes, our code, library docs. Hands a short findings note to a coder.
- **tester** (2026-12-17): runs Pest, Pint, `npm run build`, `node --test tests/js/`, Python Playwright e2e; writes tests only.
- **deployer** (2026-12-17): read-only pre-deploy gate and Laravel Cloud release steps; the owner merges and deploys.

Skills: agents load superpowers, code-review, frontend-design, ponytail-review and security-review through the Skill tool when installed, and skip them when not. `.claude/settings.json` lists the main plugins. The old `branch-head` mentions in agent files were replaced with `branch-admin`.

## Guidance
- Prefer frontend-builder or backend-builder for single-layer work.
- Use fullstack when a slice genuinely spans both layers or the split is unclear.
