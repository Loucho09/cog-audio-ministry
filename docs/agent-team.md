# The agent team

Claude Code helpers for this project. Each one is a file in `.claude/agents/`.
Claude picks the right one by itself, or you can ask by name: "use the tester agent to ...".

## The team

| Job | Agent | What it does | Changes files? |
|---|---|---|---|
| RESEARCH | `researcher` | Finds facts first: how our code works, what the Laravel/Filament docs say, what we can reuse. Gives a short note with file paths and links. | No |
| CODE | `feature-lead` | Default for new features and redesigns. Designs the screen (phone, tablet, PC, light + dark), proposes the interface, builds in small tested slices. | Yes |
| CODE | `fullstack` | Smaller jobs that touch both front end and back end. | Yes |
| CODE | `backend-builder` | Migrations, models, policies, routes, mail, schedules. | Yes |
| CODE | `frontend-builder` | Blade, Tailwind, Alpine only. | Yes |
| TEST | `tester` | Runs Pest, Pint, the Vite build, JS tests and browser checks. Writes tests. Never changes app code. | Tests only |
| REVIEW | `reviewer` | Checks bugs, security, branch scoping, roles and brand rules. | No |
| DEPLOY | `deployer` | Pre-deploy gate, release steps for Laravel Cloud, after-deploy smoke test. You press the buttons. | No |
| NOTES | `brain-keeper` | Updates the Obsidian notes in `brain/`. | `brain/` only |

## Models (cheapest that does the job)

| Agent | Model | Why |
|---|---|---|
| `researcher` | Haiku | Reads files and docs, writes a short note. Easy work. |
| `tester` | Haiku | Runs commands and reads errors. Hands tricky security tests to `backend-builder`. |
| `deployer` | Haiku | Runs a fixed checklist. |
| `brain-keeper` | Haiku | Short notes in `brain/`. Starts without CLAUDE.md, because it doesn't need it. |
| `frontend-builder` | Haiku | Blade and Tailwind edits that follow clear brand rules. |
| `backend-builder` | Sonnet | Auth, roles and branch scoping must be right. A mistake costs more than the tokens. |
| `fullstack` | Sonnet | Changes front end and back end together. |
| `reviewer` | Sonnet | Must catch security bugs that a small model misses. |
| `feature-lead` | Opus | Designs screens and module interfaces. Use it only for new features; for small changes use a builder. |

Token savers: every agent already has CLAUDE.md in its context, so no agent reads it again. `researcher`, `tester` and `deployer` have a turn limit (`maxTurns`) and short report rules.
If a Haiku agent does poor work on a task, change its `model:` line to `sonnet` in `.claude/agents/<name>.md`.

## The loop for every feature

```
researcher → feature-lead (or another coder) → tester → reviewer → fix → tester → brain-keeper → deployer
```

Example prompts:

1. "Use the researcher: how do duty swaps work now, and what can I reuse for swap history?"
2. "Use the feature-lead to build swap history. Plan first."
3. "Use the tester to run the tests for swaps, then the full suite."
4. "Use the reviewer on this branch."
5. "Use the brain-keeper to record swap history as done."
6. "Use the deployer: is this branch ready to deploy?"

Hosting note: the live site runs on Laravel Cloud. Vercel is not used, because this app needs PHP and MySQL.

## Plugins and skills the team uses

The agents load these skills when they are installed and skip them when they are not. Nothing breaks if one is missing, but the agents work better with them.

| Plugin / skill | Used by | Where it comes from |
|---|---|---|
| `superpowers` (brainstorming, writing-plans, test-driven-development, systematic-debugging, verification-before-completion, requesting-code-review, finishing-a-development-branch) | all | official marketplace |
| `code-review` | reviewer | official marketplace |
| `frontend-design` | feature-lead, frontend-builder, fullstack | official marketplace |
| `claude-security` | you, before big releases | official marketplace |
| `ponytail` (ponytail-review) | reviewer | DietrichGebert/ponytail |
| `security-review`, `run` | reviewer, deployer, tester | built into Claude Code, nothing to install |
| `security-audit` | you, before deploy | already in this repo (`.claude/skills/security-audit`) |
| `codebase-design` | feature-lead, researcher | mattpocock/skills (local skill, not in git) |
| `design` (accessibility-review), `parallax-threejs` (ship-check) | reviewer, deployer | optional; you already have them on your Claude account |

### Easiest way: let Claude Code ask you

This repo has `.claude/settings.json` that lists the main plugins. After you open the project in Claude Code and trust the folder, Claude Code can offer to install them. If it does not, use the steps below.

### Step by step (in Claude Code, in VS Code or the terminal)

1. Open Claude Code in the project folder.
2. Check what you already have: type `/plugin` and open the **Installed** tab. Skip any plugin that is already there.
3. The official marketplace (`claude-plugins-official`) is added for you the first time you start Claude Code. Refresh it:

   ```
   /plugin marketplace update claude-plugins-official
   ```

   If Claude Code says the marketplace is unknown, add it first:

   ```
   /plugin marketplace add anthropics/claude-plugins-official
   ```

4. Install the plugins from the official marketplace (one line at a time):

   ```
   /plugin install superpowers@claude-plugins-official
   /plugin install code-review@claude-plugins-official
   /plugin install frontend-design@claude-plugins-official
   /plugin install claude-security@claude-plugins-official
   ```

5. Install ponytail (it has its own marketplace):

   ```
   /plugin marketplace add DietrichGebert/ponytail
   /plugin install ponytail@ponytail
   ```

6. Restore the local `codebase-design` skill (it is listed in `skills-lock.json` but not saved in git). In a normal terminal, in the project folder:

   ```bash
   npx skills experimental_install
   ```

   Or install only that one skill:

   ```bash
   npx skills add https://github.com/mattpocock/skills --skill codebase-design
   ```

7. Restart Claude Code (close and open the panel) so the new plugins load. Type `/agents` to see the team.

### Optional: Laravel Boost (better Laravel answers)

Laravel Boost gives Claude a `search-docs` tool for the exact Laravel, Filament and Pest versions we use, plus database and log tools. The researcher and backend-builder use it when it is there.
It adds a Composer package, so the project rule applies: decide first and add a note in `brain/Decisions/`. If you want it:

```bash
composer require laravel/boost --dev
php artisan boost:install
```

Claude Code usually finds it by itself. If not:

```bash
claude mcp add -s local -t stdio laravel-boost php artisan boost:mcp
```

`boost:install` writes a `<laravel-boost-guidelines>` block into `CLAUDE.md`. Check that diff before you commit.

### Update later

```
/plugin marketplace update claude-plugins-official
```

Then open `/plugin` → **Installed** → **Update now** on each plugin.
