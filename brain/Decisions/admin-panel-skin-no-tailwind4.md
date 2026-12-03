# Admin panel skin without Filament's official theme (no Tailwind v4)
Date: 2026-12-04
Status: accepted (owner approved the whole-panel restyle 2026-12-03)
Related: [[admin-panel-restyle]], [[filament-widget-styling]], [[tailwind-v3-with-breeze]], [[admin-home-blade]]

## Context
The owner wants the whole `/admin` panel to look like the console-style admin home. Filament 5.12 ships Tailwind v4 CSS. The app uses Tailwind v3.4 (Breeze 2.4 needs it, see [[tailwind-v3-with-breeze]]).

## Decision
Do not use `php artisan make:filament-theme`. Skin the panel with:
1. `AdminPanelProvider`: `->colors()` (primary #0284C7, Slate grey), `->font()` and `->monoFont()` with the self-hosted woff2 (`LocalFontProvider`).
2. Plain CSS skin `resources/css/filament/admin-skin.css`, loaded with a `STYLES_AFTER` render hook. Overrides Filament CSS variables first, `.fi-*` classes second. No hex in the skin, tokens only.
3. Scoped Tailwind v3 bundle `resources/css/filament/admin-home.css` (own config `tailwind.admin-home.config.js`, no preflight, `important: '.cog-admin-home'`). Loaded only on the Overview page so the shared admin-home partials render inside Filament.
4. Tokens moved from `resources/css/app.css` to `resources/css/tokens.css`, imported by both (one source of truth).

## Why
- The official theme needs `tailwindcss@4` and `@tailwindcss/vite`: new NPM packages that clash with the v3 setup. CLAUDE.md needs owner approval and a note for new packages, and this one would break the build.
- Plain CSS plus Filament's own variables gives the same look with no new packages.

## Consequences
- The skin depends on Filament's internal class names and CSS variables. Recheck it after every Filament update.
- The inline theme script in `filament/head.blade.php` needs a CSP nonce or hash later (see [[Backlog]]).
- Filament's own dark-mode switch is linked to the site toggle in the browser only (see [[admin-panel-restyle]]).
