{{--
    Shared layout for the branded error pages (403, 404, 419, 429, 500, 503).
    Standalone on purpose: no session, no auth user, no database, no view composers. It must still render
    when the database is down (500/503). Do not add anything here that reads models, the session or the auth user.
    The theme script is a copy of x-site.theme-script without the account-theme sync (that one reads the auth user).
--}}
@php
    $siteName = config('ministry.name', 'COG Audio Ministry');
    $subheader = config('ministry.subheader', 'Dasmariñas');
    $homeUrl = \Illuminate\Support\Facades\Route::has('home') ? route('home') : url('/');
@endphp
<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex">

        <script>
            (function () {
                document.documentElement.classList.add('js');
                try {
                    var saved = localStorage.getItem('theme');
                    var dark = saved ? saved === 'dark' : window.matchMedia('(prefers-color-scheme: dark)').matches;
                    document.documentElement.classList.toggle('dark', dark);
                    document.documentElement.style.colorScheme = dark ? 'dark' : 'light';
                } catch (e) {}
            })();
        </script>

        <title>{{ $__env->yieldContent('status') }} {{ $__env->yieldContent('heading') }} | {{ $siteName }}</title>
        <x-site.favicons />
        <meta name="description" content="{{ $siteName }}, {{ $subheader }}.">

        <!-- Fonts: self-hosted (see app.css). Only the faces these pages use are preloaded. -->
        <link rel="preload" href="{{ asset('fonts/ministry/schibsted-grotesk-latin-400-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
        <link rel="preload" href="{{ asset('fonts/ministry/schibsted-grotesk-latin-600-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
        <link rel="preload" href="{{ asset('fonts/ministry/jetbrains-mono-latin-400-normal.woff2') }}" as="font" type="font/woff2" crossorigin>

        {{-- Self-contained: no @vite, so a bad deploy still shows a styled page. The --im-* values mirror immersive.css
             (pinned in ErrorPagesTest). Radius and timing values mirror tokens.css. --}}
        <style>
            @foreach (['Schibsted Grotesk' => [400, 700, 800], 'JetBrains Mono' => [400]] as $family => $weights)
                @foreach ($weights as $weight)
                    @@font-face { font-family: '{{ $family }}'; font-weight: {{ $weight }}; font-display: swap; src: url('{{ asset('fonts/ministry/'.\Illuminate\Support\Str::slug($family).'-latin-'.$weight.'-normal.woff2') }}') format('woff2'); }
                @endforeach
            @endforeach

            :root { color-scheme: light; --im-bg: #e4e8ed; --im-panel: #f3f5f8; --im-ink: #0f172a; --im-body: #334155; --im-line: rgba(15, 23, 42, 0.14); --im-accent: #0284c7; --im-accent-text: #0369a1; }
            :root.dark { color-scheme: dark; --im-bg: #0b1120; --im-panel: #0f172a; --im-ink: #e2e8f0; --im-body: #c9ced8; --im-line: rgba(226, 232, 240, 0.14); --im-accent: #38bdf8; --im-accent-text: #38bdf8; }
            * { box-sizing: border-box; margin: 0; padding: 0; }
            body { display: flex; flex-direction: column; min-height: 100vh; background: var(--im-bg); color: var(--im-ink); font: 1rem/1.6 'Schibsted Grotesk', system-ui, sans-serif; }
            a { color: inherit; text-decoration: none; }
            a:focus-visible, button:focus-visible { outline: 2px solid var(--im-accent); outline-offset: 3px; }
            .err-bar, main { padding-inline: clamp(20px, 5vw, 72px); }
            .err-bar { padding-top: 14px; }
            .err-brand { display: inline-flex; align-items: center; gap: 12px; min-height: 44px; line-height: 1.25; font-weight: 700; }
            .err-brand small { display: block; color: var(--im-body); font-size: 0.75rem; font-weight: 400; }
            .err-logo { width: 40px; height: 40px; flex: none; border-radius: 50%; object-fit: contain; }
            span.err-logo { display: flex; align-items: center; justify-content: center; border: 1px solid var(--im-line); font-size: 0.75rem; }
            main { flex: 1; display: flex; align-items: center; padding-block: 48px; }
            .err { width: 100%; max-width: 640px; margin-inline: auto; }
            .err-code, .err-k { font-family: 'JetBrains Mono', ui-monospace, monospace; }
            .err-code { font-size: clamp(5rem, 24vw, 10rem); line-height: 1; letter-spacing: -0.04em; color: var(--im-accent-text); padding-bottom: 16px; border-bottom: 1px solid var(--im-line); }
            .err-k { margin-top: 24px; font-size: 0.75rem; letter-spacing: 0.14em; text-transform: uppercase; color: var(--im-accent-text); }
            h1 { margin-top: 8px; font-size: clamp(2rem, 1.375rem + 2.65vw, 3.5rem); font-weight: 800; line-height: 1.05; letter-spacing: -0.035em; }
            .err-msg { margin-top: 16px; max-width: 52ch; font-size: 1.125rem; color: var(--im-body); }
            .err-actions { display: flex; flex-wrap: wrap; gap: 12px; margin-top: 32px; }
            .err-btn { display: inline-flex; flex: 1 1 100%; align-items: center; justify-content: center; min-height: 48px; padding: 0 22px; border: 1px solid var(--im-line); border-radius: 9999px; background: var(--im-panel); color: var(--im-ink); font: inherit; font-weight: 700; cursor: pointer; }
            .err-btn:hover { border-color: var(--im-accent); }
            .err-solid { background: var(--im-ink); border-color: var(--im-ink); color: var(--im-bg); }
            html:not(.js) [data-err-back] { display: none; }
            [hidden] { display: none !important; }
            @@media (min-width: 640px) { .err-btn { flex: 0 0 auto; } }
            @@media (prefers-reduced-motion: no-preference) {
                .err { animation: err-rise 600ms cubic-bezier(0.2, 0.7, 0.1, 1) both; }
                .err-btn { transition: border-color 140ms; }
                @@keyframes err-rise { from { opacity: 0; transform: translateY(16px); } }
            }
        </style>
    </head>
    <body>
        <header class="err-bar">
            <a href="{{ $homeUrl }}" class="err-brand">
                <x-site.logo class="err-logo" />
                <span>{{ $siteName }}<small>{{ $subheader }}</small></span>
            </a>
        </header>

        <main id="main">
            <div class="err">
                <p class="err-code">@yield('status')</p>
                <p class="err-k">@yield('label')</p>
                <h1>@yield('heading')</h1>
                <p class="err-msg">@yield('message')</p>

                <div class="err-actions">
                    <a href="{{ $homeUrl }}" class="err-btn err-solid">Go to the homepage</a>
                    <button type="button" class="err-btn" data-err-back onclick="history.back()">{{ __('errors.back') }}</button>
                    @yield('secondary')
                </div>
            </div>
        </main>

        {{-- Nothing to go back to (opened in a new tab): no dead button. --}}
        <script>if (history.length < 2) document.querySelector('[data-err-back]').hidden = true;</script>
    </body>
</html>
