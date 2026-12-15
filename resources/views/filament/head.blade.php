{{-- Admin panel <head> additions (STYLES_AFTER render hook, AdminPanelProvider): the brand skin, then theme sync.
     The site keeps the theme in localStorage "theme" (plus the account setting, x-site.theme-script); Filament reads
     "filament:theme:mode". The site choice is copied over before Filament's own script runs, so /admin opens in the same
     theme as the rest of the site. A change made with Filament's own switcher is copied back to the site key (browser only). --}}
@vite(['resources/css/filament/admin-skin.css', 'resources/js/admin-motion.js'])
<x-site.favicons />
<x-site.app-manifest />
<x-site.theme-script />
{{-- Live notification pop-ups: the script must run before Livewire starts Alpine; the toast stack comes from BODY_END (filament/live-notices). --}}
@auth
    <x-live-notices-script />
@endauth
<script>
    (function () {
        try {
            localStorage.setItem('filament:theme:mode', localStorage.getItem('theme') || 'system');
            window.addEventListener('theme-changed', function (event) {
                var mode = event.detail;
                if (mode === 'light' || mode === 'dark') { localStorage.setItem('theme', mode); }
                else { localStorage.removeItem('theme'); }
            });
            // The admin nav's site theme toggle (x-site.theme-toggle) tells Filament too, so both stay on the same theme.
            window.addEventListener('theme-saved', function (event) {
                window.dispatchEvent(new CustomEvent('theme-changed', { detail: event.detail.theme }));
            });
        } catch (e) {}
    })();
</script>
{{-- App version control inside the apps (components/app-version-check). --}}
<x-app-version-check />
