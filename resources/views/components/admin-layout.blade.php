@props([
    // Page title for the browser tab. Null falls back to the ministry name.
    'title' => null,
    // App\Services\AdminHome::nav(): the admin shell's current item, links and counts.
    'nav',
    // Extra <body> class: 'cog-platinum' = the Platinum colors of the admin panel (resources/css/admin-platinum.css).
    'bodyClass' => '',
])
{{-- Layout for admin Blade pages (/dashboard for admins, /roster): the admin shell instead of the member navbar.
     Same <head> as layouts/app (theme script, fonts, Vite). Members never get this layout. --}}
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

        {{-- account.css (menu, page title, cards) goes first: app.css must be able to win, as when it was one file. --}}
        @vite(['resources/css/account.css', 'resources/css/app.css', 'resources/js/app.js'])
        {{-- Page-only styles (e.g. the week board's roster.css). --}}
        @stack('head')

        <style>[x-cloak] { display: none !important; }</style>
        <x-app-version-check />
    </head>
    <body class="{{ trim('min-h-screen bg-background font-sans text-text antialiased '.$bodyClass) }}">
        <x-site.page-progress />

        <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[60] focus:rounded-console focus:bg-primary-dark focus:px-4 focus:py-2 focus:text-sm focus:font-medium focus:text-surface focus:outline-none focus:ring-2 focus:ring-primary">{{ __('Skip to content') }}</a>

        <x-admin-shell :nav="$nav" id="main" role="main">
            @if (auth()->user()->must_change_password && ! request()->routeIs('password.change'))
                <div role="status" class="mb-4 flex flex-col gap-3 rounded-card border border-accent/30 bg-accent/10 px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-sm font-medium text-accent-text">You're using a temporary password. Please change it to keep your account safe.</p>
                    <a href="{{ route('password.change') }}" class="inline-flex min-h-11 shrink-0 items-center justify-center rounded-full bg-button px-4 text-sm font-semibold text-white focus:outline-none focus:ring-2 focus:ring-primary-dark">Change password</a>
                </div>
            @endif

            {{ $slot }}
        </x-admin-shell>

        <x-live-notices />
    </body>
</html>
