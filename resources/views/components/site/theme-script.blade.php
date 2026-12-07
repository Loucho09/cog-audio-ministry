{{-- Apply the theme before the page paints (no flash): saved choice first, otherwise the device setting.
     Also adds the "js" class before paint, so the scroll reveal (data-reveal) only hides content when scripts run.
     Sets color-scheme inline so native controls and the first paint match the theme.
     Used in every layout's <head>. If a Content-Security-Policy is added later, this inline script needs a nonce or hash.
     Signed in: the account theme (Settings > Appearance, App\Services\AccountSettings) wins over this browser's choice,
     so the theme follows the account across devices. Switching the account to "system" clears the browser choice
     (the first sync of a "system" account keeps any choice this browser already had). --}}
@php
    $accountTheme = auth()->check() ? app(\App\Services\AccountSettings::class)->for(auth()->user())['theme'] : null;
@endphp
<script>
    (function () {
        document.documentElement.classList.add('js');
        try {
            // 'theme-account' = the account value this browser last synced. Only a change on the server
            // (another device, the Settings page) overrides the browser; a toggle whose save failed is kept.
            var account = @js($accountTheme);
            var synced = localStorage.getItem('theme-account');
            if (account && account !== synced) {
                if (account === 'light' || account === 'dark') { localStorage.setItem('theme', account); }
                else if (synced) { localStorage.removeItem('theme'); }
                localStorage.setItem('theme-account', account);
            }
            var saved = localStorage.getItem('theme');
            var dark = saved ? saved === 'dark' : window.matchMedia('(prefers-color-scheme: dark)').matches;
            document.documentElement.classList.toggle('dark', dark);
            document.documentElement.style.colorScheme = dark ? 'dark' : 'light';
        } catch (e) {}

        // Dark-mode circle wipe (V14 mix): the one shared theme switch animation, used by every theme toggle (site navbar,
        // member app shell, admin navigation, Filament pages). apply(wiping) must switch the theme synchronously.
        // The new theme grows as a circle from `origin` (the clicked button); CSS in resources/css/theme-wipe.css.
        // Reduced motion or no View Transitions support: apply(false) runs at once (instant switch).
        window.cogThemeWipe = function (origin, apply) {
            var root = document.documentElement;
            var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            if (reduce || typeof document.startViewTransition !== 'function') { apply(false); return; }
            var w = window.innerWidth, h = window.innerHeight;
            var box = origin && origin.getBoundingClientRect ? origin.getBoundingClientRect() : null;
            var x = box && box.width ? box.left + box.width / 2 : w / 2;
            var y = box && box.height ? box.top + box.height / 2 : h / 2;
            root.style.setProperty('--wipe-x', x + 'px');
            root.style.setProperty('--wipe-y', y + 'px');
            root.style.setProperty('--wipe-r', Math.hypot(Math.max(x, w - x), Math.max(y, h - y)) + 'px');
            root.classList.add('theme-wipe');
            var done = function () {
                root.classList.remove('theme-wipe');
                ['--wipe-x', '--wipe-y', '--wipe-r'].forEach(function (p) { root.style.removeProperty(p); });
            };
            try {
                document.startViewTransition(function () { apply(true); }).finished.then(done, done);
            } catch (e) { done(); apply(false); }
        };
    })();
</script>
