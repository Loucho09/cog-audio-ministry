# Logged-in users go to their dashboard; admin "View site as visitor" preview
Status: accepted (branch `auth-dashboard-redirect` from `main`, not merged)
Date: 2026-12-01
Related: [[admin-dashboard]], [[login-and-dashboard-decisions]], [[join-applications]], [[public-layout]], [[admins-manage-not-serve]]
Owner brief: `docs/login-redirect-prompt.md`

## Problem
- Signed-in users landed on the public homepage after login, and the navbar still said "Member Login".
- Admins had no quick way to see the site as a visitor.
- Members opening `/admin` got a raw 403.

## Decision: one place decides "home"
- `App\Support\HomeRedirect::url($user)` is the only place that picks the home URL.
  - Admins with panel access (`hasAdminAccess`: super-admin, or branch-admin with a branch) go to `/admin`.
  - Everyone else goes to `/dashboard`.
  - A user with no known role goes to `/dashboard` and a `Log::warning` is written.
- `HomeRedirect::intended()` returns to the intended URL, unless it is the homepage.
- Used by: login, email verification and confirm-password controllers, the `guest` middleware (`redirectUsersTo` in `bootstrap/app.php`), and headers.

## Homepage `/`
- `RedirectAuthenticatedFromHome`: signed-in users get a 302 to their home.
- `/` always sends `Cache-Control: no-store, private`.
- Homepage has a `pageshow` listener that reloads when the page is restored from bfcache. It reloads for everyone on `/`. This is simpler than detecting login on the client; the server decides.

## Other public pages
- `/join` and `/join/thanks` stay reachable when signed in.
- Navbar: logo goes to the user's home. "Member Login" becomes the name plus a menu (Dashboard, Profile, Log out).
- Member-area nav: "Homepage" item removed; logo goes to home.
- Known side effect: navbar and footer section links (`/#about` etc.) send signed-in users to their dashboard. Accepted.

## Members on `/admin`
- `RedirectNonAdminsFromPanel` runs as Filament `authMiddleware`. It is added to Laravel's middleware priority before `AuthenticatesRequests`, so it runs before Filament's `Authenticate`.
- Members are redirected to their home with the flash "That area is for admins."
- JSON and Livewire requests still get 403.

## Admin preview: "View site as visitor"
- `App\Support\SitePreview` sets session flag `site_preview` (expiry timestamp, 30 minutes).
- Only honored for users with admin access.
- `GET /admin/preview-site` (auth + gate `preview-site`) starts the preview and opens `/`.
- `POST /admin/preview-site/exit` clears it and goes to `/admin`.
- Entry points:
  - Filament top bar button (render hook `panels::topbar.end`; icon only on phones).
  - A section on the Filament dashboard.
  - A link on the `/dashboard` admin view.
- While active:
  - `/` renders the guest version (guest header).
  - A sticky banner sits above the header on every public page (`x-site.preview-banner`), 32px high, 36px from `sm`.
  - Responses get `X-Robots-Tag: noindex` (`MarkSitePreview` web middleware).
  - The join form validates but saves and sends nothing. It shows a fake success and the toast "Preview mode: nothing was sent."
- No contact form and no analytics exist, so nothing else needs a guard.

## Brand exception (preview banner only)
- Soft amber accent is allowed on the preview banner. Amber is otherwise only used in the hero console (see [[console-hero-color-exception]]).
- The brief's eye emoji is rendered as an inline Tabler eye icon instead. No emoji (CLAUDE.md).

## Not built
- "View as member" read-only mode. Owner asked to be asked first.

## Tests
- `tests/Feature/AuthDashboardRedirectTest.php` (Pest).
- `tests/e2e/auth_redirect.py` (Python Playwright, 390px and 1440px; see [[e2e-python-playwright]]).
- Two older tests updated for the new behavior:
  - `HomepageLayoutTest`: signed-in header is now checked on `/join`.
  - `PublishApprovalTest`: checks the homepage as a guest.
