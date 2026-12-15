{{-- Inside the app, when a link from outside (a Google result) opened the homepage: Log in or See the website.
     Shown only when partials/app-shell-detect adds the class app-choose to <html>. "Always" remembers the pick on this phone
     (localStorage cog-link-choice); the app's login page can clear it (auth/login.blade.php). Styles: "App link choice" in immersive.css. --}}
@if (auth()->guest() && ! \App\Support\SitePreview::active())
    <div class="imm-app-choice" data-app-choice role="dialog" aria-modal="true" aria-labelledby="app-choice-title" aria-describedby="app-choice-lead">
        <div class="imm-app-choice-card">
            <h2 id="app-choice-title" class="imm-app-choice-h">{{ __('auth.app_choice.heading') }}</h2>
            <p id="app-choice-lead" class="imm-app-choice-lead">{{ __('auth.app_choice.lead') }}</p>
            <div class="imm-app-choice-btns">
                <a class="imm-btn imm-solid" href="{{ route('login') }}" data-app-choice-pick="login">{{ __('auth.app_choice.login') }}</a>
                <button type="button" class="imm-btn" data-app-choice-pick="site">{{ __('auth.app_choice.site') }}</button>
            </div>
            <label class="imm-app-choice-always">
                <input type="checkbox" data-app-choice-always>
                <span>{{ __('auth.app_choice.always') }}</span>
            </label>
        </div>
    </div>
    <script>
    (function () {
        var root = document.documentElement;
        var box = document.querySelector('[data-app-choice]');
        if (!box || !root.classList.contains('app-choose')) { return; }
        var always = box.querySelector('[data-app-choice-always]');
        var choose = function (pick) {
            try {
                if (always.checked) { localStorage.setItem('cog-link-choice', pick); }
                if (pick === 'site') { sessionStorage.setItem('cog-site-mode', '1'); }
            } catch (e) {}
            if (pick === 'site') { root.classList.remove('app-choose'); }
        };
        box.querySelectorAll('[data-app-choice-pick]').forEach(function (el) {
            el.addEventListener('click', function () { choose(el.getAttribute('data-app-choice-pick')); });
        });
        box.addEventListener('keydown', function (e) { if (e.key === 'Escape') { choose('site'); } });
        box.querySelector('[data-app-choice-pick]').focus();
    })();
    </script>
@endif
