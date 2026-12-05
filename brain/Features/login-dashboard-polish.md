# Login and dashboard polish
Status: done (merged to main, merge 8644ca2)
Phase: 2 add-on (UI polish of existing Phase 2 screens; sits between Phase 2 and Phase 3). No new schema, no new packages.

Goal: Make the login and member dashboard interactive and welcoming, without changing auth or role logic.

Users: member, branch-head, branch-admin, super-admin (logged-in users). Visitors are redirected to login.

Branch: `feature/login-dashboard-polish`, cut from `fix/full-review`. `fix/full-review` is not yet merged to main, so this branch waits on that merge.

Screens / routes:
- `/login` (Breeze, themed). Slice 1.
- `/dashboard` (member home). Slice 2.

Slice 1, Login (`/login`):
- Split layout on desktop: cover photo left, form right. Form only on mobile.
- Show/hide password toggle (Alpine.js).
- Caps Lock warning while typing the password.
- Submit spinner and disabled button while submitting.
- Autofocus on email, correct `autocomplete` values.
- Throttle error shown as an alert box.
- Session status (e.g. password reset sent) styled as an alert box.
- Light and dark mode.
- Reduced motion respected (`prefers-reduced-motion`).

Slice 2, Dashboard (`/dashboard`): **OBSOLETE (2026-11-25).** This slice was never built. The earlier progress note was wrong: `resources/views/dashboard.blade.php` was still the placeholder and there was no `DashboardTest`. Superseded by [[dashboards]] (slice 1 = member dashboard, built on `feature/dashboards`). The original list below is kept for the record only.
- Time-of-day greeting (Asia/Manila time).
- Branch info card (branch name, address and contact if filled in; otherwise TODO-friendly empty state).
- Upcoming services from ALL branches (owner decision 2026-11-25). Grouped or labelled by branch, member's own branch first.
- Quick links: profile, change password, `/admin` only for admin roles.
- "Coming soon" teaser cards for Duties (Phase 4) and Announcements (Phase 5).
- 360px width check.

Data changes: none. Reads existing `users`, `branches`, `services`.

Permissions:
- `auth` and `verified` middleware on `/dashboard`.
- `/admin` link shown only when the server says the user has an admin role (same rule as `/admin` access). The check runs on the server, not only in the view.
- No change to roles, branch scoping, or login logic.

Tests:
- `DashboardTest`: guest is redirected to login; upcoming services from all branches are shown with the member's own branch first; admin link hidden for members and shown for admin roles.
- Login: existing auth tests must still pass.

Out of scope:
- Duties and announcements (Phases 4 and 5).
- Notifications (Phase 5).
- Any schema change.
- Any change to auth, roles, or throttle rules.

Progress (2026-11-25):
- `feature/login-dashboard-polish` reviewed and merged to main.
- Shared `<x-password-input>` component (show/hide eye) used on the change-password and profile update-password forms.
- Filament user edit: Status badge on the Account card is full width.
- Branch `fix/password-logout-and-login-a11y` (not yet merged):
  - Profile password change rotates `remember_token`, calls `Auth::logoutOtherDevices`, and regenerates the session (same as the forced change flow).
  - Login: email and password inputs set `aria-invalid` and `aria-describedby` to their error lists (`#email-error`, `#password-error`). The caps-lock hint is referenced only while caps lock is on.
- Items parked from review: see [[Backlog]].

Tasks: [[login-dashboard-polish-tasks]]
Notes / decisions: [[login-and-dashboard-decisions]], [[member-accounts-roles]], [[temp-password]], [[Roadmap]]
