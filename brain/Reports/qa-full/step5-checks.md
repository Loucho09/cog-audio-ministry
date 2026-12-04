# QA full check, step 5: e2e, axe, Lighthouse (browser part)

Date: 2026-12-05, branch `qa/full-check`. QA server `http://localhost:8010` (`php -S`, DB `cog_audio_test_qa`), flows on a scratch SQLite server `:8011`. Playwright with exact viewports (no `-I`).

## E2E
| Script | Result |
|---|---|
| `tests/e2e/release_sweep.py` | 840 page loads (4 roles x 3 sizes x 2 themes), 0 axe serious/critical, 0 status/console/overflow problems |
| `tests/e2e/release_flows.py` | 12/12 |
| `tests/e2e/join_modal.py` | 388/388 |
| `tests/e2e/auth_redirect.py` | 33/33 |

Sweep coverage: visitor (home, join, thanks, login, forgot/reset password, admin login, dev kit, sitemap/robots/up, redirects and 404), member (dashboard, notifications, settings, profile, scan, join, confirm-password; /admin, /roster, labels, change-password denied or bounced), branch-admin and super-admin (admin home, every resource index and create page, first record view/edit of each resource, reports, week board, labels, preview-site, plus member shell pages). 360/834/1440 x light/dark, screenshots in `docs/qa-full/e2e/sweep*` (local, untracked). Each page also checks HTTP status (allowed pages 200, no 5xx, denied pages not 200), console errors and sideways scroll. Raw results: `docs/qa-full/e2e/sweep-results.json`.

## axe
First sweep found 2 real issues, both fixed in `2fa1ea1`:
- `/admin/join-applications/{id}`: "Not provided" / "No message" placeholder contrast 2.63:1 (Filament `.fi-in-placeholder`), now the muted token.
- `/admin/gallery-images` (super-admin): table image link had no accessible name; thumbnail now has `alt`.
Final run: 0 serious or critical on every page and size. Hero console small keys did not trip axe (they only show in Lighthouse `target-size`, see below).

## Lighthouse (local, gzip proxy in front of `php -S`, no real web server, non-production env)
| Page | Preset | Performance | Accessibility | Best practices | SEO |
|---|---|---|---|---|---|
| Homepage `/` | mobile | 70 (TBT 2.1 s, LCP 1.0 s) | 97 | 100 | 69 |
| Homepage `/` | desktop | 96 | 97 | 100 | 69 |
| Member home `/dashboard` | mobile | 100 | 100 | 100 | 66 |
| Member home `/dashboard` | desktop | 100 | 100 | 100 | 66 |
| Admin `/admin` | mobile | 98 | 100 | 100 | 54 |
| Admin `/admin` | desktop | 100 | 100 | 100 | 54 |
| Admin home `/dashboard` (branch-admin) | mobile | 99 | 100 | 100 | 63 |
| Admin home `/dashboard` (branch-admin) | desktop | 100 | 100 | 100 | 63 |

Notes:
- SEO below 100 on every page is `is-crawlable` (non-production robots / noindex on signed-in pages, intended); `/admin` also lacks a meta description (Filament panel, noindex). Public homepage SEO otherwise passes.
- Homepage accessibility 97 is `target-size` on the hero console MUTE/SOLO keys and pan knobs: intentional brand exception (CLAUDE.md), already recorded in the release report.
- Homepage mobile performance stays about 70-75 (hero three.js console main-thread work). Same as release v1; remeasure on the real host (see Backlog).

## Commits
- `2fa1ea1` fix(a11y): gallery thumb alt, join application placeholder contrast; sweep covers all inventory pages

## BLOCKED
None. (Note: the classifier denied `migrate:fresh` on a scratch SQLite and a process listing, so `release_flows` reused the existing scratch SQLite `scratchpad/qa.sqlite` and its running :8011 server; it had one pending Dasma application left, so it passed once and needs a reseeded SQLite to run again.)
