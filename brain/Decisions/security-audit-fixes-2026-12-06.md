# Security audit fixes (run-1 leads)
Date: 2026-12-06
Status: done on branch `feature/security-audit-fixes` (uncommitted, waiting for owner review). Full suite after reviewer fixes: 2173 tests, 2171 pass, 2 skipped, 0 fail. Pint clean.
Related: [[security-audit-skill-and-ai-safety-rules]], [[Backlog]], [[Roadmap]]

The source-only security audit (run-1, report kept outside the repo in `~/security-audit-skill/COG_AUDIO/run-1`) left 5 leads to validate. Each lead got a Pest test first (folder `tests/Feature/Security/`), run on the old code, then the smallest fix. All 5 were **confirmed**: every test failed before the fix and passes after it.

## Per lead

1. **Announcement recipient label (branch isolation).** Confirmed. A branch-admin could type any user id into the private-message recipient select and the form showed that person's name, even from another branch. Fix: `AnnouncementResource` now takes the label only from `recipientChoices()` (own-branch members, plus the saved recipient on edit) and shows nothing for any other id. Test: `AnnouncementRecipientLabelTest` (create + edit, own-branch and saved recipient still shown).
2. **Join form mail quota.** Confirmed. The join limiter was 5 a minute per IP only, so rotating IPs had no ceiling on staff emails. Fix: the `join-form` route limiter stays 5 a minute per IP. `JoinApplicationController::store` adds a site-wide daily cap on **staff emails only**: `RateLimiter::attempt('join:notify-day', join_daily_limit, ..., 86400)` around the staff notification. Set in `config/ministry.php` as `join_daily_limit` (env `JOIN_DAILY_LIMIT`, default **30**). Over the cap the application is still saved, the applicant gets the normal thank-you, and a warning is logged; staff still see it in the Filament Join applications list. Test: `JoinDailyCapTest`. (A first version capped every POST to `/join` at the route; the reviewer flagged that about 30 junk posts could close the form for everyone for a day, so it was replaced.)
3. **Markdown injection in duty emails.** Confirmed. A member name like `[Verify your account](https://...) Doe` became a real link in the DutyAccepted, DutyDeclined and DutySwapUpdated emails. Fix: one shared helper `App\Support\MailText::escape()` (the set NewJoinApplication already used, plus `~` and `:` against strikethrough and bare-link autolinks). `<` and `>` are deliberately not escaped: the mail view already HTML-encodes them, and a backslash before the entity showed up as literal `&lt;` text (seen in a test). It escapes names in the email lines only; subjects and in-app (bell) text stay plain, because the bell is not rendered as Markdown. Also applied, as hardening, to role, event and place names in DutyAssigned and DutyReminder, and to the item name in GearReturnReminder. NewJoinApplication now uses the shared helper; AnnouncementPosted keeps its own `plain()` (different character set, left alone). Test: `MailMarkdownEscapeTest`.
4. **Skills "Records" count.** Confirmed. A branch-admin saw training-record counts from all branches. Fix: the count in `SkillResource` uses the same `visibleTo(auth()->user())` scope as the Training list. Super-admin still sees all. Test: `SkillRecordCountScopeTest`.
5. **Join form email check (enumeration).** Confirmed. With any other field invalid, the form still added "We can't take a new request with this email" only for emails that have an account or a pending request. Fix: see the decision below. Test: `JoinEmailEnumerationTest`; existing tests in `Join/JoinFormTest.php` and `QaFull/BatchDEdgesTest.php` updated to the new behaviour.

## Decision: join staff-email daily cap = 30
- Real volume is a few applications a week. 30 a day is far above that.
- Each new application emails every super-admin, the branch's admins (2 for Dasma) and the ministry inbox: about 4 emails. 30 x 4 = about 120 emails a day at worst, about a quarter of the ~500/day Gmail limit in `SPENDING-LIMITS.md`. That leaves room for invites, password resets and duty reminders.
- The cap counts only real new applications (saved rows). Invalid posts, honeypot bots and taken emails never count, so junk traffic cannot close the form. Over the cap nothing is lost: the application is saved and listed in Filament, only the email is skipped (logged as a warning).
- The owner can raise it with `JOIN_DAILY_LIMIT` in `.env` (read only through `config/ministry.php`).

## Accepted cosmetic: backslashes in plain-text email
- Laravel also sends a text/plain version of each email. There the escaped names show their backslashes (for example `Ma\. Cruz`). The HTML version, which mail apps show, looks normal. Accepted.

## Decision: neutral duplicate (no "email taken" message)
- The form no longer says when an email is taken. `StoreJoinApplicationRequest::after()` only checks availability now.
- In `JoinApplicationController::store`, under the existing cache lock, a taken email (account or pending request) gets the **same** thank-you as a new applicant (same redirect, same JSON with status 201), but nothing is saved, staff are not notified, and no email goes to the address.
- Why: `lang/en/join.php` and the forgot-password flow already promise the site never reveals who has an account. The cost: someone who already applied or has an account gets no hint. The thank-you page already says approved people get a set-password email, and members can log in as usual.
- The `join.duplicate` text and `StoreJoinApplicationRequest::duplicateMessage()` are no longer used but are kept, not deleted.

## Not done here
The remaining hardening notes from the audit report (section 6) are parked in [[Backlog]] under "Security hardening (audit run-1, 2026-12-06)".

## Hardening batch 2 (2026-12-06)
Small defense-in-depth items from the audit report (section 6), each with a Pest test in `tests/Feature/Security/`. Left uncommitted on `feature/security-audit-fixes` for owner review. Login, auth and role flows (Filament `/admin/login`, `EnsurePasswordChanged`, invite/reset token storage) were not touched and stay in [[Backlog]].

1. **Trusted hosts.** `bootstrap/app.php` calls `trustHosts()` with only the exact `APP_URL` host (anchored `^host$`, `subdomains: false`; no `www` or other subdomains). Laravel skips the check in `local` and in tests, so `TrustedHostsTest` swaps in a copy that always applies it. Choice: exact host only. The owner sets `APP_URL` to the real public address and lets the web server redirect the other spelling (`www` or not); noted in `DEPLOY.md`. Test isolation (2026-12-09, branch `fix/test-trusted-hosts-isolation`, commit b189c87, not merged): `SecurityHeadersTest` resets Symfony trusted hosts after each test and pins `APP_URL` to `https://cog-audio.test` for the HSTS test; `TrustedHostsTest` now binds `TrustHostsExceptHealthCheck` (the class `bootstrap/app.php` uses) instead of `TrustHosts`. Full suite passed: 2357 passed, 2 skipped.
2. **Site preview is a POST.** `site-preview.start` is now `POST /admin/preview-site` with CSRF. The 4 "View homepage as visitor" links (Filament sidebar footer, Filament mobile sheet, admin-home sidebar and "More" sheet) are now small forms with a submit button that keeps `data-preview-site-link`. `button.cog-admin-visit` got button resets in `resources/css/filament/admin-skin.css` (needs `npm run build`). Test: `SitePreviewPostTest`; `AuthDashboardRedirectTest` now posts.
3. **CSV formula check.** `DutyReport::safeCell` strips leading ASCII and Unicode spaces (`\s`, `\p{Z}`, U+200B-200D, U+2060, U+FEFF) before the `= + - @` check. Test: `CsvUnicodeFormulaTest`.
4. **Bundled upload paths.** `DeletesOldUploads` now rejects `..`, a leading slash or a backslash in `images/...` paths too (one shared `isSafeRelativePath`). Test: `UploadPathTest`.
5. **Intended URL after login.** New `App\Support\SafeUrl::sameSite()` holds the same-site rule (moved from `NotificationController::safeUrl`, which now calls it). `HomeRedirect::intended()` uses it, so an off-site, protocol-relative or `/\host` value falls back to the user's home. Test: `IntendedUrlTest`.
6. **Queued notification re-checks.** `DutyAssigned::shouldSend()` re-loads the duty: it must still exist, still belong to the notifiable, and not be Declined or Swapped. `NewJoinApplication::shouldSend()`: a `User` must still be super-admin, or branch-admin of the application's branch (fresh from the database); the anonymous inbox route always sends. `AnnouncementPosted::shouldSend()` also requires the member still be in `audience()`. Test: `QueuedNotificationRecheckTest`.
7. **Guest duty branch.** `DutyRosterService::assignGuest()` throws `RosterRuleViolation` ("That duty belongs to a different branch.") when the role's branch is not the event's, checked before the slot check like `assign()`. `GuestAssignRulesTest` "no slot" case now uses a same-branch role. Test: `GuestAssignBranchTest`.
8. **SkillPolicy::viewAny** now also requires `branch_id !== null` (super-admin unaffected through `Gate::before`). Test: `SkillPolicyBranchTest`.
9. **Admin home `?branch=`.** Test only: `AdminHomeBranchParamTest` (branch-admin asking for another branch gets 403; own branch and super-admin OK).
10. **Docs.** `DEPLOY.md` and `LAUNCH-DAY.md` now recommend the real proxy IPs or the Cloudflare ranges for `TRUSTED_PROXIES`; `*` only as a last resort when the origin cannot be reached directly.

Dependency audits (read-only, 2026-12-06): `composer audit` found no advisories; `npm audit --omit=dev` found 0 vulnerabilities. Nothing was upgraded.
