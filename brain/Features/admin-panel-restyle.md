# Admin panel restyle
Status: done (built, reviewed; owner check + merge pending). Built and reviewed 2026-12-04 on `feature/admin-panel-restyle` (branched from `feature/account-settings`), uncommitted, NOT merged.
Phase: 7 (post-launch UX; owner request 2026-12-03, branch `feature/admin-panel-restyle`)
Goal: `/admin` (Filament) looks like the new admin home at `/dashboard` (console style, brand tokens, light + navy dark), and the `/admin` home page shows the same overview as [[admin-dashboard-mix]], built from the same module and partials.
Users: branch-admin, super-admin (members and guests never see `/admin`)

## Scope (owner decisions 2026-12-03)
- v1 = whole-panel skin (sidebar, top bar, colors, fonts, flat 1px-border cards, `rounded-console` 6px, tables, forms, buttons, light + navy dark) + the `/admin` home page.
- v2 = per-screen tweaks (resource list/edit layouts, Reports page, login page details).

## Screens / routes
- `/admin` home: Filament page `App\Filament\Pages\Overview` (replaces `Filament\Pages\Dashboard` in the panel). Same blocks as `/dashboard` admin: header, branch switcher (super-admin, `?branch=ID`), pinned, number boxes, To do, Services this week, Recent activity, Borrowed gear. No own sidebar/rail/bottom menu: Filament's navigation is the chrome.
- Every other `/admin` screen: unchanged markup, new skin.

## Design note
Tokens only (`background`, `surface`, `text`, `body`, `muted`, `border`, `primary`, `button`, `signal`), values from the shared token file, never hex in the skin. Flat cards: `surface`, 1px `border`, 6px radius, no shadows, no rings-as-glow. Labels, nav group titles, table headers, badges, times = JetBrains Mono `.t-label` style (uppercase, tracked, small). Text = Schibsted Grotesk. Active nav item = `signal` 2px left bar (LED), not a filled pill. Primary buttons = `button` fill, white text. Danger stays Filament's red (admin only, never homepage). Tap targets 44px on touch (`pointer: coarse`).

```
PC 1280+ (light: background page, surface sidebar | dark: navy page, slate-900 sidebar)
+--------------+-------------------------------------------------------+
| COG AUDIO    | [search]                 View site  [bell] [avatar]  |  top bar: surface, 1px bottom border
| ADMIN · DASMA|-------------------------------------------------------|
|              | Good morning, Name · Dec 1 – Dec 7                     |
| | Overview 3 | 3 things need you today      [Add event][New announ.] |
|   Week board | [All][Dasma][Trece][Silang][Jabez]   (super-admin only)|
| PEOPLE       | [ pinned announcement  Seen by 12 of 30   Edit Unpin ] |
|   Members    | [BOX][BOX][BOX][BOX]  mono numbers                     |
|   Join apps 2| +-- To do ---------------+ +-- Services this week --+  |
| DUTY         | | row  [one button]      | | fill bars              |  |
| GEAR ...     | +------------------------+ +-- Recent activity -----+  |
+--------------+-------------------------------------------------------+
Tablet 768: Filament collapses sidebar to icons (sidebarCollapsibleOnDesktop) or drawer;
  boxes 4 in a row, To do full width, Services | Activity two columns.
Phone 360: top bar = [menu] COG AUDIO  [bell][avatar]; sidebar is a drawer;
  one column: header, switcher (scrolls sideways), pinned, boxes 2x2, To do, Services, Activity.
  No bottom menu inside /admin (Filament drawer is the nav); /dashboard keeps its bottom menu.
```
States: empty (each partial already has its own "nothing to do" copy), branch-admin with no branch (existing notice), loading (Livewire page load, Filament's own), error (403 for wrong branch; member redirected to `/dashboard` with "That area is for admins.").

## Interface / seam
- New `App\Services\AdminHome::for(User $admin, ?int $branchId, Closure $homeUrl): array` (view data for the overview). Moves the gathering now in `DashboardController::adminHome` so `/dashboard` and `/admin` share it. Calls `AdminOverview`, `AdminTodo`, `AnnouncementPins`, `EquipmentLoanService`, `AdminLinks` (no new rules). `$homeUrl(?int $branchId): string` builds switcher links (route `dashboard` vs the Filament page URL). Throws `AuthorizationException` (non-admin, other branch) and `ModelNotFoundException` (unknown branch), same as `AdminOverview::branchFor`.
- Blade: content column of `dashboard-admin` moves to `partials/admin-home/main.blade.php`; both `dashboard-admin` and `filament/pages/overview` include it.
- Branch scoping stays in `AdminOverview` / `visibleTo` scopes; the Filament page adds none.

## Styling seam (no new packages)
- Filament 5.12.3 ships Tailwind v4 CSS; the app uses Tailwind v3.4. Filament's official custom theme (`make:filament-theme`) needs `tailwindcss@4` + `@tailwindcss/vite` (new NPM packages, clashes with v3). Not used.
- Instead: (1) `AdminPanelProvider` `->colors()` (primary #0284C7, gray Slate), `->font()` / `->monoFont()` with `LocalFontProvider` (self-hosted woff2); (2) a plain CSS skin `resources/css/filament/admin-skin.css` (Vite input, loaded with a `STYLES_AFTER` render hook) that overrides Filament CSS variables first, `.fi-*` classes second; (3) a scoped Tailwind v3 bundle `resources/css/filament/admin-home.css` (`@config` to `tailwind.admin-home.config.js`: content = admin-home partials, no preflight, `important: '.cog-admin-home'`) loaded only on the Overview page so the shared partials render inside Filament.
- Tokens move from `app.css` into `resources/css/tokens.css`, imported by `app.css` and the skin (one source of truth).
- Dark mode: both use the `dark` class on `<html>`, but Filament stores its mode in `localStorage['filament:theme:mode']` and the site in `localStorage.theme` (+ account setting). `filament/head.blade.php` runs the site theme script and copies the site choice into Filament's key before Filament's script; a change with Filament's own switcher is copied back to `theme` (browser only, not saved to the account; v2).

## Data changes
None.

## Permissions
- branch-admin: own branch only; `?branch=other` → 403. super-admin: all branches + switcher. member: redirected to `/dashboard` with the admins-only note (existing `RedirectNonAdminsFromPanel`); Livewire/JSON → 403. guest: Filament login redirect.

## Out of scope
- Per-screen layout changes (v2), Filament login page redesign (gets the skin only), new widgets, Tailwind v4 upgrade.

## Owner answers (2026-12-03)
1. Admins now land on `/admin` after login (`HomeRedirect::url`); `/dashboard` stays reachable for admins and shows the same overview.
2. All existing Filament home widgets stay, below the overview (same visibility rules).
3. Members opening `/admin` keep the friendly redirect to `/dashboard` ("That area is for admins.").

## v2 / follow-ups
- Overview header avatar and the Filament user-menu avatar both show on `/admin` (duplicate); "View site as visitor" card + top-bar button too.
- Theme picked with Filament's switcher is not saved to the account (site toggle is).
- `x-loading-label` buttons on `/admin` have no busy spinner (submit-guard.js is not loaded in the panel); forms still work.
- Tablet 768: Filament shows the sidebar as a drawer below 1024px (no icon rail).
- Filament status badges keep Filament's success green in tables (admin only).
- Recheck the skin after every Filament update (skin overrides Filament CSS variables and `.fi-*` classes; can break silently).
- Homepage visual check in both themes after the tokens move to `resources/css/tokens.css`.

## Reviewer (2026-12-04)
- No must-fix. Should-fix fixed: `?branch=` cast safely, Livewire 403 test added, PRODUCTION-CHECKLIST build line.
- Parked items are in [[Backlog]] (section "Parked from admin-panel-restyle review").

Tasks: [[admin-panel-restyle-tasks]]
Notes / decisions: [[admin-panel-skin-no-tailwind4]] (skin without a Filament theme package), [[admins-land-on-admin]] (supersedes the landing part of [[admin-home-blade]]), [[filament-widget-styling]] (updated), [[admin-dashboard-mix]], [[admin-home-design-lock]] (design lock 2026-12-04)
