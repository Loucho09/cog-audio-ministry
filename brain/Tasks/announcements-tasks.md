# Announcements tasks
Spec: [[announcements]]

- [x] 1. Data: migration, `Announcement` model (BelongsToBranch-style scope allowing null = all branches, `live()` + `forMember()` scopes), factory, `AnnouncementPolicy`, seeder demo data. Tests: scopes, policy (cross-branch, branch-admin cannot touch all-branch), mass assignment.
- [x] 2. Filament `AnnouncementResource`: form (branch select super-admin only, title, body, pinned, email, public, publish_at, expires_at), list with status/branch/pinned filters, branch forced for branch-admins. Tests.
- [x] 3. Notify: `AnnouncementPosted` notification (database + optional mail), queued fan-out job (chunked, sets `notified_at`), dispatch on publish-now, `announcements:publish-due` command + scheduler entry. Tests (once-only, email toggle, branch targeting, scheduled).
- [x] 4. Member UI: dashboard announcements card, bell item type/icon. Tests (sees own + all-branch, not other branch, not expired/draft; order).
- [x] 5. Homepage section: public live announcements (max 3), hidden when none, both themes, 360px. Tests. Then reviewer + brain update.

Review fixes done (83a9172): chunked fan-out jobs, mail Markdown escaping, tests.
