# Announcements
Status: done (2026-11-29)
Phase: 5 (v2; v1 was [[duty-notifications]])
Goal: admins post short news to members (in-app bell + dashboard, optional email), with pinning, expiry, scheduled publish, and an optional public homepage strip.
Users: branch-admin (posts for own branch), super-admin (posts for one branch or all branches), member (reads), visitor (reads public ones on the homepage).

## Owner decisions (2026-11-29)
- Super-admin can post to one branch or "All branches" (`branch_id = null`). Branch-admins post only to their own branch (forced server-side).
- Email is a per-post checkbox "Also email members". The bell always fires. Email still respects each member's `email_notifications` toggle.
- v1 includes: pin to top, expiry date, scheduled publish, show on homepage.

## Data (new table `announcements`)
- `id`, `branch_id` (nullable FK, null = all branches), `user_id` (author, nullable FK, null on delete)
- `title` (string 120), `body` (text, plain text, max 2000; rendered escaped with line breaks, no HTML/Markdown)
- `is_pinned` bool, `send_email` bool, `is_public` bool (all default false)
- `publish_at` datetime (null = draft), `expires_at` datetime nullable (must be after `publish_at`)
- `notified_at` datetime nullable (set once when the notifications go out; prevents double sends)
- timestamps. `$fillable` defined; `notified_at` and `user_id` not fillable.

## Rules
- Live = `publish_at <= now` and (`expires_at` null or > now).
- Members see live announcements for their branch plus all-branch ones. Order: pinned first, then newest `publish_at`.
- Notify once: when an announcement goes live and `notified_at` is null, a queued fan-out sends `AnnouncementPosted` (database + mail if `send_email` and the member has email on) to members of the target branch (or all branches). Then `notified_at` is set.
  - Publish now: fan-out dispatched after save.
  - Scheduled: `announcements:publish-due` runs every 5 minutes in the scheduler and fans out due ones.
- Editing after notify does not re-notify. Deleting removes it from the dashboard; old bell items link to the dashboard and drop out gracefully.
- Recipients: users with role `member` in the target branch(es). Admins do not get their own announcements.
- Homepage: shows up to 3 live announcements with `is_public = true` (pinned first). Section hidden when none. Follows homepage brand rules (console labels, no red).

## Screens / routes
- Filament `/admin/announcements`: list (branch, status: draft/scheduled/live/expired, pinned filters), create/edit form, delete.
- Member dashboard: "Announcements" card near the top (title, date, body; pinned marker).
- Bell: new `announcement` item type, links to the dashboard.
- Homepage: small announcements section (public ones only).

## Permissions
- `AnnouncementPolicy`: branch-admin may view/create/update/delete only own-branch announcements; cannot see or create all-branch ones. Super-admin via `Gate::before`.
- Filament query uses the `visibleTo` scope; `branch_id` forced for non-super-admins.
- Members never reach `/admin`.

## Out of scope
- Rich text, images or attachments on announcements.
- Read receipts, comments, reactions.
- Per-type email preferences (see [[Backlog]]).
- Targeting by duty role or individual members.
- A separate announcements archive page (dashboard + bell only).

## Outcome (2026-11-29)
Branch `feature/announcements`. Commits: 672a2f7 data/policy/seeder, 4b2d648 Filament resource, a7d980e notify job + `announcements:publish-due` (every 5 min, withoutOverlapping), bd63516 dashboard card (max 5, pinned first) + bell `announcement` item (megaphone), 932a8f5 homepage notices, 83a9172 review fixes.
- Fan-out: atomic claim of `notified_at`, then one `SendAnnouncementChunk` job per 200 recipient IDs (`$tries=1`, timeout, `failed()` logs post + chunk). At-most-once, like duty reminders ([[reminder-delivery-at-most-once]]).
- Mail escapes Markdown, so admin text never becomes links.
- Recipients: role `member` only, author excluded (admins excluded by spec).
- Branch-admins' branch is forced server-side on create and edit (tamper test).
- Branch-admin dashboard has no card; admins use `/admin`.
- Homepage label is `CH 03B — Notices` (after services) so nothing is renumbered. Max 3 public live, hidden when none.
- Dashboard cap of 5 means many all-branch posts can push branch posts off (accepted).
- `shouldSend` live check per recipient kept (correct, cheap at church scale).
- Tests: Announcements suite about 49+ tests.
- Reviewer run, issues addressed.
- Parked in [[Backlog]]: chunk retry/resume, composite index.

## Pinning v2 (2026-12-03)
Spec: [[member-dashboard-b]]. Reuses `is_pinned` and adds `pinned_at`.
- One pin per scope: one per branch plus one all-branches pin. Pinning a new one replaces the old one in the same scope. Enforced in `AnnouncementPins`.
- Only live announcements can be pinned. Expired pins keep the flag but members do not see them.
- Decisions: [[pin-one-per-scope]], [[pin-live-only]], [[pin-visibility]].

Tasks: [[announcements-tasks]]
Notes / decisions: owner answers above (2026-11-29).
