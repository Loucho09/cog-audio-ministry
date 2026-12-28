# "18 security attacks" test (2026-12-28)

The owner shared a picture with 18 attacks. We tried the ones that apply on a local copy in production mode. The live site was not touched. None broke in; one leaked information and is fixed.

| # | Attack | Result |
|---|---|---|
| 1, 7 | HTTP/2 Rapid Reset, Request Smuggling | The host's job, not tested |
| 2, 3, 6, 18 | SAML, GraphQL, JWT, WebSocket | Not used in the app |
| 4 | 2FA code replay | No 2FA. Reset tokens and phone pairing codes work once |
| 5 | ReDoS | Very long text took 80 ms at most |
| 8 | Cache poisoning | Fake hosts refused or ignored; homepage is `no-store` |
| 9 | Unicode usernames | Accented lookalike emails share one login limit |
| 10 | Spoofed IP | Safe unless `TRUSTED_PROXIES=*` and the app can be reached without the proxy (see `DEPLOY.md`). **Owner to check the live value** |
| 11 | RLS bypass via view | No views or RLS; branch access tests pass |
| 12 | Math.random tokens | Only visuals, sound and training (code check) |
| 13 | Timing | **Fixed**, see below |
| 14, 15, 16, 17 | Padding oracle, prototype pollution, template injection, XXE | No effect where tested |

## Fixed (branch `claude/zen-franklin-y7e2yi`)
- **Timing (#13):** the answer's speed showed whether an email has an account. A failed login and a join submit now take at least 500 ms (`auth.timebox_duration` in `config/auth.php`, `JoinApplicationController`). Measured before: join 34 ms known, 62 ms new; login 294 ms known, 242 ms unknown. After: join 535 and 535; login 541 and 544. A correct login is not slowed down. Test: `tests/Feature/Security/AccountTimingTest.php`.
- **Packages:** 14 PHP packages had security warnings (11 rated high). Updated in `composer.lock` only; `composer audit` is clean.

Raise `timebox_duration` if the live server needs more than about 400 ms for one password check, or if `BCRYPT_ROUNDS` goes up.

Related: [[break-it-test-2026-12-28]]
