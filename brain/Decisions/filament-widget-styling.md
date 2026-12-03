# Filament widget styling
Date: 2026-11-25
Status: accepted. Partly superseded 2026-12-04 by [[admin-panel-skin-no-tailwind4]] (owner approved the panel skin: provider colours and fonts, plain CSS skin, scoped Tailwind v3 bundle for the admin-home partials, no new packages).
Related: [[dashboards]], [[Roadmap]], [[admin-panel-restyle]]

Decision:
- Custom Filament Blade views (widgets, site-setup view) use Filament components only.
- 2026-12-04 update: the panel has a skin (see [[admin-panel-skin-no-tailwind4]]). Arbitrary app Tailwind classes still do not render in `/admin` except inside the scoped admin-home bundle (`.cog-admin-home`). Other Filament views should keep using Filament components plus the skin's tokens.
- No official Filament theme package (`make:filament-theme` needs Tailwind v4).

Why:
- The admin panel has no custom theme, so app Tailwind classes are missing there.
- Adding a theme or package needs owner approval (see [[Backlog]] and CLAUDE.md rules).

If richer styling is needed later:
- Create a Filament theme with `php artisan make:filament-theme`.
- Ask the owner first.
