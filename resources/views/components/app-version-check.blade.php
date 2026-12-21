{{-- App version control inside the apps (brain/Features/android-app.md). Only does something inside the Android or iPhone app:
     the Android app opens the site with ?cog_app_version=<versionCode> (kept for this tab in sessionStorage, never shared with the
     phone's browser), the iPhone app's user agent has COGAudioApp-iOS/<CFBundleVersion>. On every page and each time the app comes back,
     it asks /api/app/version-check: "force" covers the page with "Update needed" (no way past it), "optional" shows "New version available"
     with Update now and Later (Later waits a day for that version). No answer (offline, error) changes nothing. --}}
<style>
    [data-app-update] { position: fixed; inset: 0; z-index: 9999; display: flex; align-items: center; justify-content: center; padding: 1.25rem; background: rgb(var(--color-text, 20 33 58) / 0.45); }
    [data-app-update][data-kind="force"] { background: rgb(var(--color-background, 233 237 242)); }
    [data-app-update] .au-box { width: 100%; max-width: 26rem; border-radius: 1.5rem; padding: 1.5rem; background: rgb(var(--color-surface, 255 255 255)); color: rgb(var(--color-text, 20 33 58)); box-shadow: 0 10px 40px rgb(0 0 0 / 0.18); font: inherit; }
    [data-app-update] h2 { margin: 0 0 0.5rem; font-size: 1.375rem; font-weight: 600; line-height: 1.25; }
    [data-app-update] p { margin: 0 0 0.75rem; font-size: 1rem; line-height: 1.45; }
    [data-app-update] .au-muted { color: rgb(var(--color-muted, 91 102 119)); font-size: 0.9375rem; }
    [data-app-update] .au-note { border: 1px solid rgb(var(--color-border, 207 214 224)); border-radius: 1rem; padding: 0.625rem 0.875rem; font-size: 0.9375rem; }
    [data-app-update] .au-btn { display: flex; align-items: center; justify-content: center; width: 100%; min-height: 3rem; margin-top: 0.75rem; border-radius: 9999px; border: 1px solid rgb(var(--color-border, 207 214 224)); background: transparent; color: inherit; font: inherit; font-weight: 600; text-decoration: none; cursor: pointer; }
    [data-app-update] .au-main { background: rgb(var(--color-text, 20 33 58)); border-color: rgb(var(--color-text, 20 33 58)); color: rgb(var(--color-surface, 255 255 255)); }
    [data-app-update] .au-btn:focus-visible { outline: 2px solid rgb(var(--color-primary, 47 106 163)); outline-offset: 2px; }
</style>
<script data-update-check>
(function () {
    var words = @js([
        'optional_title' => __('app_update.optional_title'),
        'optional_body' => __('app_update.optional_body'),
        'force_title' => __('app_update.force_title'),
        'force_body' => __('app_update.force_body'),
        'alarm' => __('app_update.alarm'),
        'update_now' => __('app_update.update_now'),
        'later' => __('app_update.later'),
        'download' => __('app_update.download'),
    ]);
    var checkUrl = @js(route('app.version-check'));
    var DAY = 24 * 60 * 60 * 1000;

    function installed() {
        var ios = /COGAudioApp-iOS\/(\d{1,10})/.exec(navigator.userAgent);
        if (ios) { return { platform: 'ios', version: ios[1] }; }
        try {
            var url = new URL(location.href);
            var given = url.searchParams.get('cog_app_version');
            if (given !== null) {
                if (/^\d{1,10}$/.test(given)) { sessionStorage.setItem('cog-app-version', given); }
                url.searchParams.delete('cog_app_version');
                history.replaceState(history.state, '', url.pathname + url.search + url.hash);
            }
            // Android 0.3 and older never send their version. They open the site from our own app (referrer
            // android-app://<package>, never the Google app's or the phone's browser), so count them as build 3.
            var ownApp = @js('android-app://'.config('ministry.android.package'));
            if (given === null && !sessionStorage.getItem('cog-app-version') && (document.referrer === ownApp || document.referrer.indexOf(ownApp + '/') === 0)) {
                sessionStorage.setItem('cog-app-version', '3');
            }
            var kept = sessionStorage.getItem('cog-app-version');
            return kept ? { platform: 'android', version: kept } : null;
        } catch (e) { return null; }
    }

    var app = installed();
    if (!app) { return; }
    var lastAsked = 0;

    function close() {
        var open = document.querySelector('[data-app-update]');
        if (open) { open.remove(); }
    }

    function button(text, main, href) {
        var b = document.createElement(href ? 'a' : 'button');
        b.className = 'au-btn' + (main ? ' au-main' : '');
        b.textContent = text;
        if (href) { b.href = href; b.rel = 'noopener'; } else { b.type = 'button'; }
        return b;
    }

    function show(answer) {
        var force = answer.status === 'force';
        var open = document.querySelector('[data-app-update]');
        if (open && open.getAttribute('data-kind') === answer.status) { return; }
        close();

        var cover = document.createElement('div');
        cover.setAttribute('data-app-update', '');
        cover.setAttribute('data-kind', answer.status);
        var box = document.createElement('div');
        box.className = 'au-box';
        box.setAttribute('role', force ? 'alertdialog' : 'dialog');
        box.setAttribute('aria-modal', 'true');
        box.setAttribute('aria-labelledby', 'app-update-title');
        var title = document.createElement('h2');
        title.id = 'app-update-title';
        title.textContent = force ? words.force_title : words.optional_title;
        box.appendChild(title);
        var body = document.createElement('p');
        body.textContent = answer.message || (force ? words.force_body : words.optional_body);
        box.appendChild(body);
        if (force) {
            var note = document.createElement('p');
            note.className = 'au-note';
            note.textContent = words.alarm;
            box.appendChild(note);
        }
        if (answer.download_url) { box.appendChild(button(force ? words.download : words.update_now, true, answer.download_url)); }
        if (!force) {
            var later = button(words.later, false);
            later.addEventListener('click', function () {
                try { localStorage.setItem('cog-update-later', JSON.stringify({ platform: app.platform, version: answer.latest_version, until: Date.now() + DAY })); } catch (e) {}
                close();
            });
            box.appendChild(later);
            cover.addEventListener('keydown', function (e) { if (e.key === 'Escape') { later.click(); } });
        }
        cover.appendChild(box);
        document.body.appendChild(cover);
        var first = box.querySelector('.au-btn');
        if (first) { first.focus(); }
    }

    function snoozed(answer) {
        try {
            var later = JSON.parse(localStorage.getItem('cog-update-later') || 'null');
            return !!later && later.platform === app.platform && later.version === answer.latest_version && later.until > Date.now();
        } catch (e) { return false; }
    }

    function check() {
        if (Date.now() - lastAsked < 30000) { return; }
        lastAsked = Date.now();
        fetch(checkUrl + '?platform=' + app.platform + '&version=' + app.version, { headers: { Accept: 'application/json' }, credentials: 'omit' })
            .then(function (res) { return res.ok ? res.json() : null; })
            .then(function (answer) {
                if (!answer) { return; }
                if (answer.status === 'force' || (answer.status === 'optional' && !snoozed(answer))) { show(answer); }
                else if (answer.status === 'up_to_date') { close(); }
            })
            .catch(function () {});
    }

    if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', check); } else { check(); }
    document.addEventListener('visibilitychange', function () { if (document.visibilityState === 'visible') { check(); } });
})();
</script>
