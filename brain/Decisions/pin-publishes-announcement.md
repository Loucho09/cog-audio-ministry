# Pinning sends the post, and the pin card always says "Seen by X of Y"
Date: 2026-12-04
Status: decided (feature-lead, owner asked for the recommended fix)
Related: [[admin-panel-restyle]], docs/design/admin-dashboard/reference/DESIGN-LOCK.md

## Problem
The admin home pinned card said "Not sent to members yet" when no member had been notified about the pinned post. The design lock shows only "Seen by X of Y".

## Choice
1. **Only a published (live) post can be pinned.** This rule was already in `AnnouncementPins::pin` and the Filament form. A pinned post is therefore always visible to its members.
2. **Pinning sends a post that was never sent.** If the post's `notified_at` is empty, `AnnouncementPins::pin` dispatches `NotifyAnnouncementRecipients`. That job claims the post once, so pinning never sends twice.
3. **"Seen by X of Y" is always shown.** Y is the number of members it was sent to. If it was never sent to anyone (for example older or seeded posts), Y is the members it is for (`Announcement::audience()`), and X is 0. The card never says "0 of 0" or "Not sent".

`Announcement::audience()` is now the single definition of "who this post is for". The send job and the seen count both use it.

## Why
- It keeps the design copy, and the count stays honest.
- Option 1 already existed, so there is no new rule for admins to learn.
- Rejected: auto-publishing a draft when it is pinned. A draft would go live without the admin choosing "Post now".

## Also (same day)
- Only the super-admin can edit or unpin an all-branches pin. This was already true in `AnnouncementPolicy` (`belongsToBranch(null)` is false). The admin home now asks the policy (`canManage`) before it shows Edit / Unpin, so a branch admin sees the global pin without buttons.
- For a branch admin, the panel's edit page for a global post answers 404, because the resource query never finds it. The unpin route answers 403.
