{{-- Homepage-only layout for the immersive 3D design (brain/Features/homepage-immersive.md).
     Same <head> as components/public-layout (meta, theme script, fonts, Vite) plus the homepage stylesheet; its own
     chapter rail and 3D stage. Header and footer (x-immersive.bar / footer) are shared with components/public-layout. --}}
@props([
    'title' => null,
    // The whole <title> as given (the homepage's search title), instead of "Title | Site name".
    'fullTitle' => null,
    'description' => null,
])

@php
    $siteName = config('ministry.name');
    $pageTitle = $fullTitle ?? ($title ? $title.' | '.$siteName : $siteName);
    $metaDescription = filled($description) ? $description : $siteName.', '.config('ministry.subheader').'.';
    $sitePreview = \App\Support\SitePreview::active();
@endphp

<!DOCTYPE html>
<html lang="en" class="imm-html">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover, interactive-widget=resizes-content">
        @include('partials.app-shell-detect', ['redirect' => true])

        <x-site.theme-script />

        <title>{{ $pageTitle }}</title>
        <meta name="description" content="{{ $metaDescription }}">
        <link rel="canonical" href="{{ url()->current() }}">
        @if (filled(config('ministry.google_site_verification')))
            <meta name="google-site-verification" content="{{ config('ministry.google_site_verification') }}">
        @endif

        <x-site.favicons />

        <meta property="og:title" content="{{ $pageTitle }}">
        <meta property="og:description" content="{{ $metaDescription }}">
        <meta property="og:type" content="website">
        <meta property="og:url" content="{{ url()->current() }}">
        <meta property="og:image" content="{{ asset('images/cover-1200.webp') }}">
        <meta property="og:site_name" content="{{ $siteName }}">

        <meta name="twitter:card" content="summary_large_image">
        <meta name="twitter:title" content="{{ $pageTitle }}">
        <meta name="twitter:description" content="{{ $metaDescription }}">
        <meta name="twitter:image" content="{{ asset('images/cover-1200.webp') }}">

        <link rel="preload" href="{{ asset('fonts/ministry/schibsted-grotesk-latin-400-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
        <link rel="preload" href="{{ asset('fonts/ministry/schibsted-grotesk-latin-600-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
        <link rel="preload" href="{{ asset('fonts/ministry/jetbrains-mono-latin-400-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
        <link rel="preload" href="{{ asset('fonts/ministry/montserrat-latin-800-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
        <link rel="preload" href="{{ asset('fonts/ministry/allison-latin-400-normal.woff2') }}" as="font" type="font/woff2" crossorigin>

        @vite(['resources/css/app.css', 'resources/css/immersive.css', 'resources/js/app.js'])

        <style>[x-cloak] { display: none !important; }</style>

        {{-- Structured data for Google (App\Support\StructuredData), pushed by the page. --}}
        @stack('structured-data')
        <x-app-version-check />
    </head>
    <body class="imm-body font-sans antialiased">
        <x-site.page-progress />
        @include('partials.app-link-choice')

        <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[60] focus:rounded-md focus:bg-primary-dark focus:px-4 focus:py-2 focus:text-sm focus:font-medium focus:text-white focus:outline-none focus:ring-2 focus:ring-accent">
            Skip to content
        </a>

        @if ($sitePreview)
            <x-site.preview-banner />
        @endif

        {{-- The 3D stage (resources/js/immersive/scene.js). Decorative; removed when WebGL is not available. --}}
        <canvas id="imm-gl" class="imm-gl" aria-hidden="true" data-logo="{{ asset('images/cog-church-logo-256.png') }}"></canvas>
        <div class="imm-vignette" aria-hidden="true"></div>

        <div class="imm {{ $sitePreview ? 'imm-preview' : '' }}" data-immersive>
            <x-immersive.bar :home="true" />

            {{-- Chapter rail (PC): filled by resources/js/immersive/index.js from the chapters' data-name. --}}
            <nav class="imm-rail" data-imm-rail aria-label="Chapters"></nav>

            <main id="main" class="imm-main">
                {{ $slot }}
            </main>

            <x-immersive.footer :home="true" />
        </div>

        {{-- Back after login can restore this page from the back/forward cache; reload so the server redirects a signed-in user. --}}
        <script>window.addEventListener('pageshow', (e) => { if (e.persisted) location.reload(); });</script>
    </body>
</html>
