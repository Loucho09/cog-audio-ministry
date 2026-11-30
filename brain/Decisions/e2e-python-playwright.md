# Browser tests: Python Playwright in tests/e2e
Date: 2026-11-30
Status: accepted
Related: [[join-modal-fix-and-audit]], [[Backlog]], [[00-Index]]

Decision: browser tests live in `tests/e2e/*.py` and use Python Playwright. Playwright for Python is already installed on the dev machine and is used for QA scripts.

Why:
- No new Composer or NPM package added (CLAUDE.md asks for owner approval and a note in Decisions for any package).
- Python Playwright is outside the PHP and Node dependency tree, so it does not change `composer.json` or `package.json`.

How to run:
1. `npm run build`
2. `php artisan serve` (localhost:8000)
3. `python tests/e2e/join_modal.py`

Notes:
- `join_modal.py` submits one application per viewport, each with a unique email, because the join form rate limit is 5 per minute.
- These scripts are not part of `php artisan test` and are not run in CI yet (see [[Backlog]]).
