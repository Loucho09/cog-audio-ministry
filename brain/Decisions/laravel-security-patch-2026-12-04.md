# Laravel framework security patch (2026-12-04)

Status: done (release/v1 run). Related: [[symfony-security-patch-2026-11-30]], [[release-v1]].

`composer audit` reported a high advisory for `laravel/framework` v13.43.0: GHSA-c25c-x5r7-2v5m ("Numeric validation can exhaust resources via extreme exponent input", affected >=13.0.0,<13.44.1).

Fix: `composer update laravel/framework` only (allowed by the release brief: security updates of installed packages). Result: v13.43.0 → v13.45.0, no other package changed. `composer audit` clean after.
