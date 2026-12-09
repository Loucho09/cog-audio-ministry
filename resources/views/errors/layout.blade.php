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

        <!-- Styles only: no homepage JS, no three.js -->
        {{-- Guard: a missing build (bad deploy) must not break the error page itself. --}}
        @if (\Illuminate\Support\Facades\Vite::isRunningHot() || \Illuminate\Support\Facades\Vite::manifestHash())
            @vite(['resources/css/app.css'])
        @endif
    </head>
    <body class="flex min-h-screen flex-col bg-background font-sans text-text antialiased">
        <header class="px-5 pt-6 sm:px-8">
            <a
                href="{{ $homeUrl }}"
                class="inline-flex min-h-11 items-center gap-3 rounded-console focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-signal focus-visible:ring-offset-2 focus-visible:ring-offset-background"
            >
                <x-site.logo />
                <span class="leading-tight">
                    <span class="block text-base font-bold tracking-tight text-text">{{ $siteName }}</span>
                    <span class="block text-xs text-text/70">{{ $subheader }}</span>
                </span>
            </a>
        </header>

        <main id="main" class="flex flex-1 items-center px-5 py-10 sm:px-8">
            <div class="mx-auto w-full max-w-xl rounded-console border border-text/15 bg-surface p-6 sm:p-10">
                <p class="t-label text-text/70">ERR {{ $__env->yieldContent('status') }} &mdash; {{ $__env->yieldContent('label') }}</p>

                <h1 class="mt-4 t-h2 font-bold tracking-tight text-text">{{ $__env->yieldContent('heading') }}</h1>

                <p class="mt-4 t-lead text-text/80">@yield('message')</p>

                <div class="mt-8 flex flex-col gap-3 sm:flex-row sm:items-center">
                    <x-button :href="$homeUrl" :underline="false" class="w-full sm:w-auto">Go to the homepage</x-button>

                    @hasSection('secondary')
                        @yield('secondary')
                    @endif
                </div>
            </div>
        </main>
    </body>
</html>
