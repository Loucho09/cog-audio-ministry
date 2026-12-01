# Decision: no Content-Security-Policy in v1

Date: 2026-12-01
Status: accepted
Related: [[Roadmap]], [[production-launch-tasks]], [[Backlog]]

## Context
Phase 7 adds a security-headers middleware (X-Frame-Options, nosniff, Referrer-Policy, Permissions-Policy, HSTS in production). A Content-Security-Policy was considered.

## Decision
No CSP in v1. The other headers ship now.

## Why
- Alpine, Filament, GSAP, Lenis and three.js rely on inline scripts and styles. A strict policy would break the site or need nonces across all of them.
- No time to test every page (public, member, admin, scanner) under a strict policy before launch.

## Recommendation for v2
- Add a `Content-Security-Policy-Report-Only` header first, with a report endpoint or log.
- Review reports on the public pages and `/admin`, then tune the policy (nonces or hashes) before enforcing it.
