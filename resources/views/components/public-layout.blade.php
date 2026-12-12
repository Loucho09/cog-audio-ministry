@props([
    'title' => null,
    'description' => null,
    // Navbar floats over a dark hero and turns solid on scroll. Defaults to true on the homepage only.
    'transparentNav' => null,
    // Share preview overrides (Facebook, Messenger, X). Pages that leave them out keep the site defaults below.
    'ogTitle' => null,
    'ogDescription' => null,
    'ogUrl' => null,
    'ogImage' => null,
    'ogImageAlt' => null,
])

@php
    $siteName = config('ministry.name');
    $pageTitle = $title ? $title.' | '.$siteName : $siteName;
    $metaDescription = filled($description) ? $description : $siteName.', '.config('ministry.subheader').'.';
    $transparentNav = $transparentNav ?? request()->routeIs('home');
    $shareTitle = $ogTitle ?? $pageTitle;
    $shareDescription = $ogDescription ?? $metaDescription;
    $shareImage = $ogImage ?? asset('images/cover-1200.webp');
    // Admin "View site as visitor" mode: banner on top, guest header and content below (App\Support\SitePreview).
    $sitePreview = \App\Support\SitePreview::active();
@endphp

<!DOCTYPE html>
<html lang="en" class="scroll-pt-20 motion-safe:scroll-smooth">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, interactive-widget=resizes-content">

        <x-site.theme-script />

        <title>{{ $pageTitle }}</title>
        <meta name="description" content="{{ $metaDescription }}">
        <link rel="canonical" href="{{ url()->current() }}">

        {{-- Per-page head tags pushed by components (e.g. the hero's wordmark preload). --}}
        @stack('head')

        <x-site.favicons />

        <!-- Open Graph -->
        <meta property="og:title" content="{{ $shareTitle }}">
        <meta property="og:description" content="{{ $shareDescription }}">
        <meta property="og:type" content="website">
        <meta property="og:url" content="{{ $ogUrl ?? url()->current() }}">
        <meta property="og:image" content="{{ $shareImage }}">
        @if ($ogImage)
            <meta property="og:image:type" content="image/jpeg">
            <meta property="og:image:width" content="1200">
            <meta property="og:image:height" content="630">
        @endif
        @if ($ogImageAlt)
            <meta property="og:image:alt" content="{{ $ogImageAlt }}">
        @endif
        <meta property="og:site_name" content="{{ $siteName }}">

        <!-- Twitter / X -->
        <meta name="twitter:card" content="summary_large_image">
        <meta name="twitter:title" content="{{ $shareTitle }}">
        <meta name="twitter:description" content="{{ $shareDescription }}">
        <meta name="twitter:image" content="{{ $shareImage }}">

        <!-- Fonts: self-hosted (see app.css). The first-screen ones are preloaded so the text does not reflow when they arrive. -->
        <link rel="preload" href="{{ asset('fonts/ministry/schibsted-grotesk-latin-400-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
        <link rel="preload" href="{{ asset('fonts/ministry/schibsted-grotesk-latin-600-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
        <link rel="preload" href="{{ asset('fonts/ministry/jetbrains-mono-latin-400-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
        <link rel="preload" href="{{ asset('fonts/ministry/montserrat-latin-800-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
        <link rel="preload" href="{{ asset('fonts/ministry/allison-latin-400-normal.woff2') }}" as="font" type="font/woff2" crossorigin>

        <!-- Scripts / Styles -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])

        <!-- Hide Alpine-controlled elements until Alpine initialises -->
        <style>[x-cloak] { display: none !important; }</style>
    </head>
    <body class="flex min-h-screen flex-col bg-background font-sans text-text antialiased">
        <x-site.page-progress />

        <a
            href="#main"
            class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[60] focus:rounded-md focus:bg-primary-dark focus:px-4 focus:py-2 focus:text-sm focus:font-medium focus:text-white focus:outline-none focus:ring-2 focus:ring-accent"
        >
            Skip to content
        </a>

        @if ($sitePreview)
            <x-site.preview-banner />
        @endif

        <x-site.navbar :transparent="$transparentNav" :offset="$sitePreview" />

        <main id="main" class="flex-1">
            {{ $slot }}
        </main>

        <x-site.footer />

        @if (request()->routeIs('home'))
            {{-- Back after login can restore this page from the back/forward cache; reload so the server redirects a signed-in user. --}}
            <script>window.addEventListener('pageshow', (e) => { if (e.persisted) location.reload(); });</script>
        @endif
    </body>
</html>
