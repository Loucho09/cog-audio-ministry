# Member dashboard B ("Simple big cards")
Status: planned
Phase: 7 (post-launch UX; owner prompt `docs/member-dashboard-b-prompt.md`, 2026-12-03)
Goal: Redesign the member `/dashboard` to Design B (simple big cards, Tagalog-friendly, easy for non-techy members) on phone, tablet and PC, and add one pinned announcement per scope that every member and admin of that scope sees.
Users: member (dashboard), branch-admin + super-admin (pin/unpin, see pin on admin overview)

## Screens / routes
- `/dashboard` (member role only; admins keep `dashboard-admin`). Design reference: `docs/design/member-dashboard-b/{phone,tablet,desktop}.dc.html` (look only).
- Phone (< md, check 360px): header (initial avatar, "Hi, [Name]", bell) → pinned card → blue "What to do now" card (`MemberTodo` first item, "Yes, I'll serve" / "I can't", "1 OF N · NEXT: …", empty "Wala kang kailangang gawin ngayon. Salamat!") → This week (date block, service, time · role, status pill, See all) → Gear with you (Return; hidden if none) → Other announcements (Got it) → fixed bottom menu (Home, Schedule, raised round Scan gear, Covers, Me) + bottom padding.
- Tablet (md–lg): left icon rail (Home, Schedule, Covers, Me, Scan at bottom); pinned full width; to-do card with stacked buttons on the right; 2 columns: This week | Gear + Other announcements.
- PC (lg+): left sidebar with words (Home, My schedule, Covers, Days I can't serve, My training, My profile, dark Scan gear); header "Hi, [Name]" + heading "May N kang gagawin ngayon", bell + avatar; pinned full width; 2 columns: left (wider) to-do + This week, right Gear + Other announcements; max width ~1120px centered.
- Admin overview (`dashboard-admin`): small "Pinned" card showing the pins the admin can see (full redesign is prompt 2).
- Filament Announcements: existing "Pin to top" toggle now goes through the pin module; "Pinned" badge in the list.

## Data changes
- `announcements.is_pinned` already exists (boolean, default false). Add `pinned_at` (nullable timestamp). Migration plan in the tasks note; owner approves before S1.
- No change to `branch_id`: null already means "All branches" (super-admin only).

## Permissions
- Pinned by branch-admin: every member and admin of that branch. Super-admin "All branches" pin: everyone in all branches.
- Max ONE pin per branch + ONE all-branches pin; pinning a new one unpins the old one in the same scope. Order: all-branches pin first, then branch pin.
- Members cannot close a pin; members cannot pin/unpin (403). Branch-admin pins only in own branch (403 otherwise), never all-branches. Super-admin pins anywhere.
- Guest: redirected to login, never sees pins.
- Scoping through `AnnouncementPolicy` + `BelongsToBranch::visibleTo` / `forMember`, never in Blade.

## Rules
- Reuse `MemberTodo`, `DutySwapService::coverableBy`, `EquipmentLoanService::openLoansOf`, notifications, existing routes (`duties.accept/decline`, `swaps.*`, `notifications.read`, `equipment.*`). No business logic in Blade or controllers.
- Glossary words kept: "Yes, I'll serve", "I can't", "I can cover", "Looking for cover", "Covered", "your admin".
- Theme tokens only, `rounded-console`, `font-sans`/`font-mono`, 44px tap targets, real `<button>`/`<a>`, light + dark, no sideways scroll. No new packages.

## Owner decisions (2026-12-03)
- "Confirmed" pill uses `primary`, not green (brand rule kept).
- "Got it" on Other announcements marks the member's unread `AnnouncementPosted` notification read (`notifications.read`); the button shows only when that unread notification exists. No new table.
- Admin overview gets a small "Pinned" card in S2; full admin redesign stays in prompt 2.
- Interface (`AnnouncementPins`) and `pinned_at` migration plan approved.

## Out of scope
- Admin dashboard redesign (prompt 2, `docs/admin-dashboard-prompt.md`).
- Per-user read receipts for announcements (no new table).
- Members dismissing a pin.

Tasks: [[member-dashboard-b-tasks]]
Notes / decisions: [[announcements]], [[simple-ux-member-home]], [[dashboards]]
