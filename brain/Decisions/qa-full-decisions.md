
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
