{{-- Apply the theme before the page paints (no flash): saved choice first, otherwise the device setting.
     Also adds the "js" class before paint, so the scroll reveal (data-reveal) only hides content when scripts run.
     Sets color-scheme inline so native controls and the first paint match the theme.
     Used in every layout's <head>. If a Content-Security-Policy is added later, this inline script needs a nonce or hash.
     Signed in: the account theme (Settings > Appearance, App\Services\AccountSettings) wins over this browser's choice,
     so the theme follows the account across devices. "system" clears the browser choice. --}}
@php
    $accountTheme = auth()->check() ? app(\App\Services\AccountSettings::class)->for(auth()->user())['theme'] : null;
@endphp
<script>
    (function () {
        document.documentElement.classList.add('js');
        try {
            var account = @js($accountTheme);
            if (account === 'light' || account === 'dark') { localStorage.setItem('theme', account); }
            else if (account === 'system') { localStorage.removeItem('theme'); }
            var saved = localStorage.getItem('theme');
            var dark = saved ? saved === 'dark' : window.matchMedia('(prefers-color-scheme: dark)').matches;
            document.documentElement.classList.toggle('dark', dark);
            document.documentElement.style.colorScheme = dark ? 'dark' : 'light';
        } catch (e) {}
    })();
</script>
