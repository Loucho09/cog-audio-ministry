# Production launch tasks (Phase 7)
Roadmap: [[Roadmap]] Phase 7. Started 2026-12-01 (autonomous run, owner said "finish all phase").

- [x] Slice 1: security hardening: trusted proxies, force HTTPS in production, security-headers middleware (HSTS prod only, X-Frame-Options, X-Content-Type-Options, Referrer-Policy, Permissions-Policy with camera=self for the scanner; no strict CSP in v1), secure session cookie in production, demo seeders refuse to run in production (only branches, roles, services seed). Tests.
- [x] Slice 2: SEO: `/sitemap.xml` (public pages only), `robots.txt` (sitemap link, disallow /admin, /dashboard and member pages), canonical + meta description on public pages. Tests.
- [x] Slice 3: `DEPLOY.md`, `PRODUCTION-CHECKLIST.md`, `RUNBOOK.md` (deploy, back up, add a branch).
- [x] Slice 4: a11y + perf pass (360px and 1440px, light and dark; scripted Playwright checks, Lighthouse not available). Fixed: meta description on login and forgot-password, one `h4` to `h3` on the member cover card, hero console label contrast (9px labels now 4.8:1 light, 5.2:1 dark). Parked in Backlog: hero console keys under 44px, gallery image dims, dashboard ViewTransition console error. Homepage LCP ~560ms locally, no horizontal overflow, no console errors on public pages, focus ring present on Tab. `composer audit` / `npm audit` findings parked for owner.
- [ ] Owner only (cannot be done by Claude): server, domain + HTTPS, production `.env`, mail App Password on cogdasmaaudio@gmail.com, queue worker, cron, MySQL backup, manual super-admin, phone smoke test, push.
