# Admin panel restyle: tasks
Spec: [[admin-panel-restyle]]
Branch: `feature/admin-panel-restyle`

## [x] S1: shared view data + main partial (no visual change)
Files: `app/Services/AdminHome.php` (new), `app/Http/Controllers/DashboardController.php`, `resources/views/dashboard-admin.blade.php`, `resources/views/partials/admin-home/main.blade.php` (new), `resources/views/partials/admin-home/switcher.blade.php` (+ test `tests/Feature/AdminHomeDataTest.php`)
- `AdminHome::for()` returns the same array the controller builds today; switcher links via `$homeUrl`.
- Tests: existing `/dashboard` admin tests stay green; `AdminHome::for` branch-admin own branch, other branch throws, super-admin null = all, member throws.

## [x] S2: tokens file + skin wiring
Files: `resources/css/tokens.css` (new, moved from `app.css`), `resources/css/app.css`, `resources/css/filament/admin-skin.css` (new), `vite.config.js`, `app/Providers/Filament/AdminPanelProvider.php`
- Colors (primary, gray Slate), LocalFontProvider for Schibsted Grotesk + JetBrains Mono, STYLES_AFTER hook loads the skin. Base: page/sidebar/topbar backgrounds, 1px borders, 6px radius, no shadows, navy dark.
- Tests: `/admin` renders for branch-admin and includes the skin asset; homepage still renders. Manual: homepage looks unchanged in both themes.

## [x] S3: skin for tables, forms, buttons, nav, touch targets
Files: `resources/css/filament/admin-skin.css`, `resources/views/filament/brand.blade.php` (new, "ADMIN · BRANCH" mono label), `AdminPanelProvider.php`
- Mono `.t-label` for table headers, nav group labels, badges; `signal` left bar for active nav; `button` fill for primary; 44px min height on `pointer: coarse`; modals, dropdowns, notifications flat.
- Tests: brand label shows own branch for branch-admin, "ALL BRANCHES" for super-admin.

## [x] S4: scoped Tailwind bundle for the partials
Files: `tailwind.admin-home.config.js` (new, reuses main theme), `resources/css/filament/admin-home.css` (new), `vite.config.js`
- No preflight, `important: '.cog-admin-home'`, content = `resources/views/partials/admin-home/**`, `partials/dashboard-borrowed`, `filament/pages/overview`.
- Check: `npm run build` passes; bundle size noted.

## [x] S5: Filament Overview page
Files: `app/Filament/Pages/Overview.php` (new, extends Filament Dashboard, `#[Url] ?int $branch`), `resources/views/filament/pages/overview.blade.php` (new), `AdminPanelProvider.php` (swap Dashboard, home widgets, preview-site-card scope), `tests/Feature/AdminPanelHomeTest.php` (new)
- Tests: guest → login; member → redirect `/dashboard` with note; branch-admin sees own counts/to-dos, not another branch's event/application; branch-admin `?branch=other` → 403; super-admin sees all + switcher, `?branch=X` narrows; unknown branch → 404. Mass assignment: n/a (read-only page, no new writes).

## [x] S6: finish
- [x] Full `php artisan test`, `npm run build`, pint.
- [x] Reviewer run 2026-12-04: no must-fix; should-fix addressed.
- [x] brain-keeper: spec done, [[filament-widget-styling]] updated, decisions written.
- [ ] Owner manual check: phone 360 / tablet 768 / PC 1280, light + dark, every resource list + edit + Reports. Then merge (owner decides).

## Result (2026-12-04)
- All slices built, uncommitted on the branch. Landing change: admins land on `/admin` (owner answer 1); tests updated in `AuthDashboardRedirectTest`, `AdminHomeViewTest`, `PendingApplicationsWidgetTest`.
- New tests: `tests/Feature/Admin/AdminHomeDataTest.php`, `AdminPanelSkinTest.php`, `AdminPanelHomeTest.php`.
- Full suite (parallel): 1796 passed, 1 failed (`MemberDashboardBTest` "counts action items", passes alone: likely flaky under parallel), 1 other not passed/skipped.
- Theme sync note: Filament uses `filament:theme:mode`, not `theme` (spec updated).
