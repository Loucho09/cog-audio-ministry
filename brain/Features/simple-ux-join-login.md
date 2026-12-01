# Simple UX phase 7: join and first login wording
Status: in progress (2026-12-01, `feature/simple-ux-join-login`)
Phase: 6 (last phase of [[simple-ux]])
Goal: the join form, login, forgot-password, set-password and forced password change use plain, warm words. Errors never blame the person. Say WHY a new password is needed, and show the password rules before typing.
Users: visitor (join form), member, branch-admin, super-admin (login and password screens)
Screens / routes: `/join` and the homepage join modal, `/login`, `/forgot-password`, `/reset-password/{token}` (set password), `/change-password` (forced change). No new routes.
Data changes: none. No schema, package, auth logic, guard, middleware, rate-limit, role or redirect change. Wording only.
Permissions: unchanged.
Out of scope: Tagalog files, any auth behaviour, the controller's expired-link text (tests and the view match on it; backlog).

## Decisions (auto-approved under autonomous run mode 2026-12-01)
- **Duplicate email stays neutral.** Today one message covers "already a member" and "already applied", so nothing about account existence leaks. The principle example ("That email is already with us. Try logging in.") would confirm an account exists, so it is NOT used. New text: "We can't take a new request with this email. If you already asked to join or have an account, please wait for our reply or try logging in." Same text for both cases, tested.
- Wrong email and unknown email already share one login error. New text keeps that.
- Wording moves into `lang/en/join.php` and `lang/en/auth.php` (the framework's default `auth.php` is overridden). `terms.php` stays for shared nouns.
- Join form labels and help were already plain; only the server messages change. The client-side message "That email looks incomplete." stays (contract test).

## Slices
See [[simple-ux-join-login-tasks]].
