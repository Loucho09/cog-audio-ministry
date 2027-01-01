{{-- Homepage-only layout for the immersive 3D design (brain/Features/homepage-immersive.md).
     Same <head> as components/public-layout (meta, theme script, fonts, Vite) plus the homepage stylesheet; its own
     header, chapter rail and footer. Every other public page keeps components/public-layout unchanged. --}}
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

    $links = collect([
        ['label' => 'About', 'id' => 'about'],
        ['label' => 'What we do', 'id' => 'what-we-do'],
        ['label' => 'Services', 'id' => 'services'],
        ['label' => 'Churches', 'id' => 'churches'],
        ['label' => 'Gallery', 'id' => 'gallery'],
        app(\App\Support\HomepageTeam::class)->isVisible() ? ['label' => 'Team', 'id' => 'team'] : null,
        ['label' => 'Contact', 'id' => 'contact'],
    ])->filter()->values();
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
        <meta property="og:image" content="{{ asset('images/og-site.jpg') }}">
        <meta property="og:image:type" content="image/jpeg">
        <meta property="og:image:width" content="1200">
        <meta property="og:image:height" content="630">
        <meta property="og:image:alt" content="A sound console with the COG Audio logo and the words: Serving together with heart and harmony.">
        <meta property="og:site_name" content="{{ $siteName }}">

        <meta name="twitter:card" content="summary_large_image">
        <meta name="twitter:title" content="{{ $pageTitle }}">
        <meta name="twitter:description" content="{{ $metaDescription }}">
        <meta name="twitter:image" content="{{ asset('images/og-site.jpg') }}">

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
        {{-- Opening intro (components/immersive/intro): first in <body> so it covers the page before the first paint. --}}
        <x-immersive.intro />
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
            <header class="imm-bar" data-imm-bar>
                <a class="imm-brand" href="#top" aria-label="{{ $siteName }} {{ config('ministry.subheader') }} home">
                    <x-site.logo />
                    <span><b>{{ $siteName }}</b><small>{{ config('ministry.subheader') }}</small></span>
                </a>
                <nav class="imm-nav" aria-label="Sections">
                    @foreach ($links as $link)
                        <a href="{{ route('home') }}#{{ $link['id'] }}">{{ $link['label'] }}</a>
                    @endforeach
                </nav>
                <div class="imm-bar-r">
                    {{-- The site's own toggle (Alpine): same storage key, device-setting follow and theme-change event.
                         data-imm-theme-switch: resources/js/immersive/index.js reveals the new theme from the cross (homepage only). --}}
                    <x-site.theme-toggle class="imm-pill imm-ic" data-imm-theme-switch />
                    <a class="imm-pill imm-md-up" href="{{ route('login') }}">{{ __('auth.log_in') }}</a>
                    <a class="imm-pill imm-solid imm-md-up" href="#join">Join</a>
                    {{-- Phones (below md): one solid pill to sign in; the hero's "Join the team" card stays the join entry point.
                         Signed in (only admins in site preview reach `/`): their home (App\Support\HomeRedirect). --}}
                    @auth
                        <a class="imm-pill imm-solid imm-md-down" href="{{ \App\Support\HomeRedirect::url(auth()->user()) }}" data-imm-mobile-account>Dashboard</a>
                    @else
                        <a class="imm-pill imm-solid imm-md-down" href="{{ route('login') }}" data-imm-mobile-account>{{ __('auth.log_in') }}</a>
                    @endauth
                </div>
            </header>

            {{-- Chapter rail (PC): filled by resources/js/immersive/index.js from the chapters' data-name. --}}
            <nav class="imm-rail" data-imm-rail aria-label="Chapters"></nav>

            <main id="main" class="imm-main">
                {{ $slot }}
            </main>

            {{-- Footer: the wordmark beside the links, then one thin row with the copyright and Contact / back to top. --}}
            <footer class="imm-footer">
                <div class="imm-footer-top">
                    <span class="imm-footer-mark" role="img" aria-label="{{ $siteName }}"></span>
                    <span class="imm-footer-links">
                        <a href="{{ route('join.create') }}">Apply to join</a>
                        <a href="{{ route('serve') }}">Ways to serve</a>
                        <a href="{{ route('churches.index') }}">Our churches</a>
                        <a href="{{ route('privacy') }}">Privacy</a>
                        <a href="{{ route('terms') }}">Terms</a>
                        <a href="{{ route('login') }}">Member Login</a>
                    </span>
                </div>
                <div class="imm-footer-bar">
                    <span>&copy; {{ $siteName }} &middot; {{ config('ministry.subheader') }}</span>
                    <span class="imm-footer-end">
                        <a href="#contact">Contact</a>
                        <span aria-hidden="true">/</span>
                        <a href="#top">Back to the mixer <span aria-hidden="true">&uarr;</span></a>
                    </span>
                </div>
            </footer>
        </div>

        {{-- Back after login can restore this page from the back/forward cache; reload so the server redirects a signed-in user. --}}
        <script>window.addEventListener('pageshow', (e) => { if (e.persisted) location.reload(); });</script>
    </body>
</html>
