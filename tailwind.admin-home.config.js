import base from './tailwind.config.js';

/**
 * Tailwind v3 build for the admin overview partials when they render inside Filament (/admin home).
 * Same theme as the site; only the classes those partials use; no preflight (Filament keeps its own base);
 * every utility is scoped under .cog-admin-home so it never leaks into or fights Filament's Tailwind v4 CSS.
 * Spec: brain/Features/admin-panel-restyle.md.
 */
/** @type {import('tailwindcss').Config} */
export default {
    ...base,
    content: [
        './resources/views/partials/admin-home/**/*.blade.php',
        './resources/views/partials/dashboard-borrowed.blade.php',
        './resources/views/filament/pages/overview.blade.php',
        './resources/views/filament/mobile-nav.blade.php',
        './resources/views/filament/pages/reports.blade.php',
        './resources/views/filament/pages/training-progress-detail.blade.php',
        './resources/views/components/admin-shell.blade.php',
        './resources/views/components/admin-nav.blade.php',
        './resources/views/components/sign-in-as-banner.blade.php',
        './resources/views/components/photo-reminder-strip.blade.php',
        './resources/views/components/nav-tools.blade.php',
        './resources/views/components/site/theme-toggle.blade.php',
        './resources/views/components/site/logo.blade.php',
        './resources/views/components/notification-bell.blade.php',
        './resources/views/components/notification-item.blade.php',
        './resources/views/components/notification-icon.blade.php',
        './resources/views/components/live-notices.blade.php',
        './resources/views/components/phone-push.blade.php',
        './resources/views/components/loading-label.blade.php',
        './resources/views/components/tabler-icon.blade.php',
        './resources/views/components/site/button.blade.php',
        './resources/views/components/card.blade.php',
        './resources/views/components/button.blade.php',
        './resources/views/equipment/labels.blade.php',
    ],
    important: '.cog-admin-home',
    corePlugins: { ...(base.corePlugins ?? {}), preflight: false },
    plugins: [],
};
