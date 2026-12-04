
## 2026-12-04 Super-admin and personal member abilities (step 3A)
NEEDS OWNER CONFIRMATION. Gate::before let super-admin pass `respond`, `offerSwap`, `claim`, swap `cancel` and MemberUnavailability create/delete. Services already rejected other people's duties (no data changed, but a redirect not a 403), and the SA could delete another member's availability entry (real hole). Now Gate::before returns null (policy decides) for those abilities, so a super-admin gets 403 acting as a member. `unpin` stays open to the SA (admin function). Tests: tests/Feature/QaFull/SuperAdminPersonalAbilitiesTest.php.

## 2026-12-04 Step 3A security findings (no code change needed)
- `/dev/kit` is 404 outside local (tested).
- Null-branch gallery images and team members are shared: any branch-admin may view, only super-admin may change. Intended, tested.
- `SkillPolicy::viewAny` lacks a `branch_id !== null` check; skills are a global catalogue and every branch-admin has a branch (admin limit), so impact is nil. Left as is.
- `verified` middleware is a no-op: User does not implement MustVerifyEmail (Breeze line commented out), and approved accounts have `email_verified_at = null`. No gating difference between `auth` and `auth,verified` routes. Consistent with the approval-by-set-password flow. Left as is.
- `/filament/exports|imports` download routes exist but there are no exports/imports tables or classes; guests get 401, signed-in users get an error (500, no data). Harmless dead routes.
- Reports and Overview: branch-admin forging a branch gets own branch only (Reports) or 403 (Overview). Tested.

## Step 3D (batch D) - NEEDS OWNER CONFIRMATION
- **Signed-in pages send `Cache-Control: no-store, private`** (`SecurityHeaders`). Why: after logout, the browser Back button showed the cached member dashboard (name, duties) on a shared phone. Trade-off: signed-in pages are no longer restored instantly by the browser's back/forward cache; Back re-fetches. Visitor pages are unchanged. Easy to revert (one `if` block).
- **Bell label says "Notifications, 9+ unread"** when more than 9 are unread (was the exact number). Why: the visible badge reads "9+", and WCAG 2.5.3 (axe `label-content-name-mismatch`, serious) needs the visible text inside the accessible name. The exact count is still in the dropdown.

## Step 4 (UI/UX consistency) - NEEDS OWNER CONFIRMATION
Audit: [[ui-audit]] (`brain/Reports/qa-full/ui-audit.md`). Owner away, so the safest choice was taken and logged here.
- **Gear words follow the Glossary ("Bring back", "Gear stickers")** (a11b63c, 62a3a0c). Member home button "Return" -> "Bring back"; sticker sheet title "Gear stickers" and printed hint "Scan to borrow or bring back" (only new prints change); Filament gear "Mark returned" -> "Mark brought back", "QR label" -> "Gear sticker", "Print QR labels" -> "Print gear stickers"; scan page "Return for them" -> "Bring back for them". Action names in code are unchanged.
- **Events page button is "Create this month's services"** (was "Generate events"), the same name as the week board button that opens it (a672bc0). The form still allows up to 3 months. Service form section "Default duty slots" -> "Default spots"; remove toast "Assignment removed" -> "Duty removed".
- **Switch knobs in dark mode use the ink token (#E2E8F0), not pure white, and no shadow** (9dd0537), on Settings, Profile and Filament toggles. Admin skip link radius -> rounded-console.
- **Kept (clash listed, not changed):** Filament nav "Join applications", "Covers & swaps", "Events", "Roster" (admin restyle design lock) vs Glossary words; site preview banner amber ([[auth-dashboard-redirect]]) vs "no amber in the app" ([[simple-ux-principles]]).

## Run-wide checklist: every NEEDS OWNER CONFIRMATION item (QA 2026-12-04/05)
Owner: tick each one after your check. Items above (3A, 3D, step 4) are the detailed ones; this list adds the rest from the run.
- [ ] Step 0: duty-response-alerts, live-notifications and the More sheet landed as one commit `ed6e3d6` on `feature/duty-response-alerts` (shared files could not be split). Accept, or split later. See [[duty-response-alerts-decisions]], [[live-notifications-decisions]].
- [ ] Step 2: QA database is `cog_audio_test_qa` (the DB user can only create `cog_audio_test%`). Test data only; real DB untouched.
- [ ] Step 3A: Super-admin personal-ability carve-out (see top of this file).
- [ ] Step 3B: Reminder wording says "today" or "tomorrow"; the day word is fixed when the reminder is scheduled (`36672eb`), and in-app reminder text is localised. Confirm the wording. See [[duty-notifications]].
- [ ] Step 3C: Escape closes the pop-up only (not the page); bell and menu carry `aria-haspopup`. Commit hash not logged; see progress log 19:11. See [[live-notifications]].
- [ ] Step 3C: "Send message" aria-label and the activity link tap target (`527a4fa`). Confirm the label wording.
- [ ] Step 3D: `Cache-Control: no-store, private` on signed-in pages (see above).
- [ ] Step 3D: Bell label "9+ unread" wording (see above).
- [ ] Step 4: Availability errors show under each field, not in a list above the form (`274340d`). See [[duty-availability]].
- [ ] Step 4: Gear, roster and button wording (`a11b63c`, `62a3a0c`, `a672bc0`, `8c1836e`). See above.
- [ ] Step 4: Switch knobs, flat cards and rounded-console radius (`9dd0537`, `4d91b53`, `c506907`, `cb85689`, `73d7c48`, `f1bbd12`, `1e245a4`, `425a1cf`).
- [ ] Tagalog: `live` strings in `lang/tl/terms.php` are marked TODO owner; `tl` report plurals are not parity-shaped with `en` (TODO owner). See [[tagalog-strings]].

## Ops notes for the owner (not decisions, but must be known)
- (a) `Gate::before` gives the super-admin a pass on every ability except a short list. That list is string-matched on ability names: `'respond'`, `'offerSwap'`, `'claim'`, `'cancel'`. **Renaming a policy method silently restores allow-all for the super-admin on that ability.** If you rename one, update the list in `Gate::before` and add a test in `tests/Feature/QaFull/SuperAdminPersonalAbilitiesTest.php`.
- (b) `release_flows.py` consumed the last pending Dasma application in the scratch SQLite database. The scratch DB needs a reseed (`php artisan migrate:fresh --seed` on that DB) before the script can run again.
