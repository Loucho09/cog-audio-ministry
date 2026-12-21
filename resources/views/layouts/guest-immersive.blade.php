{{-- Immersive variant of layouts/guest (<x-guest-layout immersive>), used by the login, forgot password, reset password and "Get the app" pages.
     Same look as the homepage (components/immersive/layout, resources/css/immersive.css): platinum light mode (Clean Minimalist Light), navy
     dark mode, blue dust and a soft cross of light (resources/js/immersive/login-dust.js, a small 2D canvas loaded after
     first paint), a frosted panel for the page content. The exception is recorded in brain/Decisions/homepage-immersive-3d.md.
     Included by layouts/guest, so $slot, $siteName, $pageTitle and $description come from there. --}}
@php
    $verse = config('ministry.scripture.login');
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="imm-html">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        @include('partials.app-shell-detect')
        <meta name="csrf-token" content="{{ csrf_token() }}">
        @unless ($indexable ?? false)
            <meta name="robots" content="noindex">
        @endunless

        <x-site.theme-script />

        <title>{{ $pageTitle }}</title>

        <x-site.favicons />
        @if (request()->routeIs('login'))
            <x-site.app-manifest />
        @endif
        <meta name="description" content="{{ $description ?? $siteName.', '.config('ministry.subheader').'.' }}">

        <link rel="preload" href="{{ asset('fonts/ministry/schibsted-grotesk-latin-400-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
        <link rel="preload" href="{{ asset('fonts/ministry/schibsted-grotesk-latin-600-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
        <link rel="preload" href="{{ asset('fonts/ministry/montserrat-latin-800-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
        <link rel="preload" href="{{ asset('fonts/ministry/allison-latin-400-normal.woff2') }}" as="font" type="font/woff2" crossorigin>

        @vite(['resources/css/app.css', 'resources/css/immersive.css', 'resources/js/app.js'])

        <style>[x-cloak] { display: none !important; }</style>
        <x-app-version-check />
    </head>
    <body class="imm-body font-sans antialiased">
        <x-site.page-progress />

        <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[60] focus:rounded-console focus:bg-primary-dark focus:px-4 focus:py-2 focus:text-sm focus:font-medium focus:text-white focus:outline-none focus:ring-2 focus:ring-accent">
            Skip to content
        </a>

        @if ($racket ?? false)
            {{-- Background: a blurred, dimmed photo of the app's console (immersive.css, .rk-bg). Decorative. --}}
            <div class="rk-bg" aria-hidden="true"></div>
        @else
            {{-- Background: blue dust + cross of light. Decorative; stays empty (plain page colour) without JS. --}}
            <canvas class="imm-gl" aria-hidden="true" data-imm-dust></canvas>
            <div class="imm-vignette" aria-hidden="true"></div>
        @endif

        <div class="imm imm-login">
            <header class="imm-bar">
                <a class="imm-brand" href="{{ route('home') }}" aria-label="{{ $siteName }} {{ config('ministry.subheader') }} home">
                    <x-site.logo />
                    <span><b>{{ $siteName }}</b><small>{{ config('ministry.subheader') }}</small></span>
                </a>
                <div class="imm-bar-r">
                    <x-site.theme-toggle class="imm-pill imm-ic" />
                    <a class="imm-pill" href="{{ route('home') }}" data-app-hide><span aria-hidden="true">&larr;</span> {{ __('auth.login.home') }}</a>
                </div>
            </header>

            <main id="main" @class(['imm-login-main', 'rk-main' => $racket ?? false])>
                @unless ($racket ?? false)
                {{-- Decorative intro: wordmark and verse (the page heading lives in the panel). --}}
                <div class="imm-login-intro" aria-hidden="true">
                    <span class="imm-mono imm-login-k"><span class="imm-login-dot"></span>{{ __('auth.login.members_area') }}</span>
                    <div class="imm-wm imm-login-wm"><span class="imm-cog">COG</span><span class="imm-aud">Audio</span></div>
                    @if (filled($verse['text'] ?? null))
                        <p class="imm-login-verse">&ldquo;{{ $verse['text'] }}&rdquo;<span class="imm-ref imm-mono">{{ $verse['reference'] ?? '' }}</span></p>
                    @endif
                </div>
                @endunless

                <section @class(['imm-login-panel' => ! ($racket ?? false), 'rk-panel' => $racket ?? false]) aria-labelledby="page-title">
                    {{ $slot }}
                </section>
            </main>
        </div>
    </body>
</html>
