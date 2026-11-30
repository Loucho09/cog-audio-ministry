# Symfony security patch (2026-11-30)
Status: accepted (owner approved 2026-11-30: "approve the symfony update")
Related: [[join-modal-fix-and-audit]], [[Backlog]], [[00-Index]]

Context: `composer audit` reported 6 advisories in symfony/html-sanitizer, http-kernel, mailer and routing at 8.1.11 (fixed in 8.1.12+).

Decision: run `composer update` with `-W` for the affected packages, pinned to ~8.1.12.

Applied:
- symfony/html-sanitizer and symfony/http-kernel 8.1.13
- symfony/mailer, symfony/routing and symfony/var-dumper 8.1.12
- symfony/error-handler, event-dispatcher, http-foundation and mime 8.2.0 (pulled in by the update)
- league/uri and league/uri-interfaces 7.10.1
- New transitive package symfony/polyfill-deepclone 1.43.2 (required by the new versions)

Result: `composer audit` clean. Full Pest suite 1077 passed, 1 skipped.

Notes: the 8.2.0 minors came in with the `-W` update. Accepted after the test run. No new direct package was added.
