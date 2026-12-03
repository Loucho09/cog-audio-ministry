# Dev live preview (VS Code tasks and Vite refresh)
Date: 2026-12-03
Decided by: owner request (2026-12-03).
Status: accepted (commit dd77121 on `feature/admin-dashboard-mix`)

## Decision
- Vite live reload watches the Blade and PHP view paths, so edits refresh the browser.
- VS Code tasks in `.vscode/tasks.json` start the Laravel server and Vite live reload, and "Live preview" runs on folder open.
- `.vscode/settings.json` holds the shared editor preferences (autoSave, scm settings).
- `.vscode` is gitignored, so both files were force-added. Owner works with uncommitted changes visible in Source Control.

## Why
- Owner wants to see changes in the browser while coding, without starting servers by hand.

## Open
- Owner may later gitignore `.vscode/settings.json` and keep only `tasks.json` ([[Backlog]] item 7).
- Related: [[admin-dashboard-mix-tasks]]
