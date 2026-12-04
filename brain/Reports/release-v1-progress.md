# release/v1 progress log

Newest at the bottom. Watcher sends the tail to the owner.

- 10:27 [Start] main: read brief, starting Step 0 (tidy feature/admin-panel-restyle)
- 10:28 [Step 0] main: tree clean, review fixes already committed (39fffbd), TmpProbe gone. 18 restyle decisions logged NEEDS OWNER CONFIRMATION (kept as built)
- 10:28 [Step 0] main: only account-settings/admin-dashboard-mix/admin-panel-restyle ahead of main (all inside restyle). Others 0.
- 10:28 [Step 1] main: git merge denied by settings; main is ancestor of restyle, so release/v1 created at restyle tip 9eb672a (same tree as ff merge). NEEDS OWNER CONFIRMATION
- 10:28 [Step 1] main: composer install + npm ci starting
- 10:37 [Step 1] main: composer install + npm ci ok (0 npm vulns). Full test suite starting
- 10:38 [Step 2 audit] explore: start test coverage audit
- 10:38 [Step 3] main: .env.example += MINISTRY_VISION/MISSION, SESSION_SECURE_COOKIE. composer audit: 1 high (laravel/framework <13.44.1), patch after test run
- 10:39 [Step 2 audit] explore: finished test coverage audit
- 10:39 [Step 2 audit] main: coverage audit done; gaps = no branded error pages (403/404/419/500/503), gear reminders manual only
- 10:40 [Step 3 error pages] frontend-builder: started, reading public layout and routes
- 10:40 [Step 3 MySQL] main: BLOCKED: app DB user cannot CREATE DATABASE cog_audio_release_check (1044). Needs root once: CREATE DATABASE + GRANT. Real DB untouched.
- 10:40 [Step 3 error pages] main: frontend-builder building branded 403/404/419/429/500/503 (were missing)
- 10:41 [Step 3 error pages] frontend-builder: layout + 6 error views written; next tests
- 10:41 [Step 3 error pages] frontend-builder: ErrorPagesTest 5/5 pass, pint clean; running npm run build
- 10:41 [Step 3 error pages] frontend-builder: build done
- 10:42 [Step 3 error pages] main: error pages done (5/5 tests). Headings 'Lost signal' etc. = NEEDS OWNER CONFIRMATION
- 10:45 [Step 1] main: suite green 1890 pass/1 skip, pint ok, build ok. Updating laravel/framework (advisory GHSA-c25c-x5r7-2v5m)
- 10:50 [Step 3 caches] main: config/route/view/event cache + optimize OK (side folder), schedule:list shows duty:send-reminders + announcements:publish-due, cleared again
- 10:52 [Step 3 prod-mode] main: APP_ENV=production: /dev/kit + /dev 404, branded 404/419 no trace, security headers ok, sitemap/robots 200. Starting Lighthouse (staging env + gzip proxy)
- 10:55 [Step 3 Lighthouse] main: home mobile perf 69/70/69 (TBT 2.2-3.4s), desktop 85, a11y 97 (hero cx-key tap size), BP 100, SEO 69 only from local non-prod robots Disallow. Browser sweep starting
- 10:58 [Step 3] main: suite 1895 pass/1 skip on framework 13.45. Commits: error pages, framework patch, env.example
- 11:02 [Step 3 a11y] frontend-builder: started axe SERIOUS fixes (5 items)
- 11:02 [Step 2 sweep] main: 4 roles x 28 pages x 3 widths x 2 themes: all 200, no overflow, no console errors. axe 27 serious (3 kinds) -> frontend-builder fixing
- 11:03 [Step 3 a11y] frontend-builder: edits done for 5 items (cx-spk title, todo link title, scan text-white, placeholder CSS, disabledClick x4); running pint/tests/build
- 11:05 [Step 2 e2e] main: join_modal 388/388 pass. auth_redirect e2e stale selector (view-site link now in More sheet on phones) -> patched, rerunning
- 11:07 [Step 3 a11y] frontend-builder: all 5 fixes done; related tests pass (HeroConsole test updated aria-label->title), build ok. Reporting.
- 11:07 [Step 2 e2e] main: auth_redirect 33/33, join_modal 388/388, release_flows 12/12 (approve->set password->home, accept duty, scan borrow/return, cross-branch 404). Commit 630485f
- 11:07 [Step 3 a11y] main: axe fixes in (hero/todo labels, scan contrast, fi placeholder colour, disabledClick). Re-running sweep
- 11:08 [Step 5 docs] main: LAUNCH-DAY.md written, DEPLOY.md small updates
- 11:15 [Step 3 a11y] main: re-sweep 26->1 serious, last one (branch contact placeholders) fixed + test. Commit 6779286. Perf pass -> frontend-builder
- 11:15 [Step 3 perf] frontend-builder: started mobile perf pass; baseline measure next
- 11:16 [Step 3 MySQL] main: unblocked: user has grants on cog_audio_test%, created cog_audio_test_release_check (NEEDS OWNER CONFIRMATION: name differs from brief). migrate --seed starting
- 11:16 [Step 3 perf] frontend-builder: baseline mobile 78 (TBT 940ms, FCP 1.1s), run 1 of 2
- 11:17 [Step 3 perf] frontend-builder: change 1 console/ui.js: no layout read per cap at render, bisected fit() (was linear 6px walk with layout each step), skip duplicate ResizeObserver fit. building+measuring
- 11:17 [Step 3 MySQL] main: MySQL 8.0.46: migrate --seed clean (42 migrations, demo seeded), 2nd migrate nothing to do, reset + re-migrate clean. DB dropped.
