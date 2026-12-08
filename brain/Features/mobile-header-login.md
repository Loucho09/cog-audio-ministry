# Mobile header Login pill (homepage)
Status: done
Phase: 7

Goal: on the homepage immersive header, below 768px, replace the top-right "Join" pill with one "Login" pill (guests) or "Dashboard" pill (signed-in). The hero "Join the team" card stays the mobile join entry point.

Users: visitor | member | branch-admin | super-admin

Screens / routes:
- `/` (homepage, immersive 3D): header only.
- Guest: "Login" -> `route('login')`.
- Signed-in: "Dashboard" -> home for the role (`/admin` for admins, `/dashboard` for members).
- Desktop (768px and up): unchanged ("Log in" outline + "Join" solid).

Data changes: none.

Permissions: none new. Dashboard target reuses the existing home redirect.

Out of scope:
- Desktop header.
- Join entry in the header on mobile (hero card covers it).
- Changing the hero card.

Build notes:
- Files: `resources/views/components/immersive/layout.blade.php`, `resources/css/immersive.css` (dead `.imm-hide-xs` rule removed after review).
- Tests: 2 new tests in `tests/Feature/HomepageImmersiveTest.php`.
- Commit 1980451 on `feature/mobile-header-login` (not merged; owner merges).
- Checked by screenshot at 375px and 768px, light and dark, guest only. Signed-in view covered by test only.

Open questions: see [[Backlog]] (mobile header items).

Tasks: none (single slice).
Notes / decisions: [[homepage-immersive-3d]], [[homepage-immersive]]
