# Announcements
Status: planned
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

Tasks: [[announcements-tasks]]
Notes / decisions: owner answers above (2026-11-29).
