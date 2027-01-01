@props([
    // Page title for the browser tab (e.g. "Dashboard"). Null falls back to the ministry name.
    'title' => null,
])
{{-- Pages for every signed-in account: member home, notifications, profile, settings, scan gear. Platinum colors (resources/css/admin-platinum.css).
     Members get the member menu (x-member-nav). Admins get their own admin menu (x-admin-nav), so the way back to /admin is always there. --}}

@php
    $siteName = config('ministry.name');
    $pageTitle = $title ? $title.' | '.$siteName : $siteName;
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover, interactive-widget=resizes-content">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="robots" content="noindex">

        <x-site.theme-script />

        <title>{{ $pageTitle }}</title>

        <x-site.favicons />
        <x-site.app-manifest />
        <meta name="description" content="{{ $siteName }}, {{ config('ministry.subheader') }}.">

        <!-- Fonts -->

        <!-- Scripts / Styles -->
        {{-- account.css (menu, page title, cards) goes first: app.css must be able to win, as when it was one file. --}}
        @vite(['resources/css/account.css', 'resources/css/app.css', 'resources/js/app.js'])

        {{-- Page-only styles (the member home's member-home.css). --}}
        @stack('head')

        <style>[x-cloak] { display: none !important; }</style>
        <x-app-version-check />
    </head>
    <body class="cog-platinum flex min-h-screen flex-col bg-background font-sans text-text antialiased">
        <x-immersive.intro app-only />
        <x-site.page-progress />

        <a
            href="#main"
            class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[60] focus:rounded-full focus:bg-primary-dark focus:px-4 focus:py-2 focus:text-sm focus:font-medium focus:text-surface focus:outline-none focus:ring-2 focus:ring-accent"
        >
            Skip to content
        </a>

        @if (auth()->user()?->hasAdminAccess())
            <x-admin-nav />
        @elseif (auth()->check())
            <x-member-nav />
        @endif

        {{-- Same side padding and width as x-admin-shell. Below 1024px the bottom padding keeps the content clear of the bottom bar. --}}
        <main id="main" class="mx-auto w-full min-w-0 max-w-[90rem] flex-1 px-4 pb-[calc(7rem+env(safe-area-inset-bottom))] pt-3 sm:px-6 sm:pt-4 lg:px-7 lg:pb-12">
            @if (auth()->user()?->must_change_password && ! request()->routeIs('password.change'))
                <div role="status" class="mb-4 flex flex-col gap-3 rounded-card border border-accent/30 bg-accent/10 px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-sm font-medium text-accent-text">You're using a temporary password. Please change it to keep your account safe.</p>
                    <a href="{{ route('password.change') }}" class="inline-flex min-h-11 shrink-0 items-center justify-center rounded-full bg-button px-4 text-sm font-semibold text-white hover:opacity-90 focus:outline-none focus:ring-2 focus:ring-primary-dark">Change password</a>
                </div>
            @endif

            @isset($header)
                <div class="mb-6">
                    {{ $header }}
                </div>
            @endisset

            {{ $slot }}
        </main>

        <x-live-notices />
        <x-arrival-check />
    </body>
</html>
