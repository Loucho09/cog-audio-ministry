@props([
    // Page title for the browser tab (e.g. "Dashboard"). Null falls back to the ministry name.
    'title' => null,
    // False when the page prints the notification bell itself (member home), so the navbar skips it.
    'bell' => true,
    // True widens the content container (member home only, Design B). Default keeps max-w-7xl.
    'wide' => false,
])

@php
    $siteName = config('ministry.name');
    $pageTitle = $title ? $title.' | '.$siteName : $siteName;
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="robots" content="noindex">

        <x-site.theme-script />

        <title>{{ $pageTitle }}</title>

        <x-site.favicons />
        <meta name="description" content="{{ $siteName }}, {{ config('ministry.subheader') }}.">

        <!-- Fonts -->

        <!-- Scripts / Styles -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])

        <style>[x-cloak] { display: none !important; }</style>
    </head>
    <body class="flex min-h-screen flex-col bg-background font-sans text-text antialiased">
        <x-site.page-progress />

        <a
            href="#main"
            class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[60] focus:rounded-full focus:bg-primary-dark focus:px-4 focus:py-2 focus:text-sm focus:font-medium focus:text-surface focus:outline-none focus:ring-2 focus:ring-accent"
        >
            Skip to content
        </a>

        {{-- App shell V14: top bar, icon rail (640+), phone bottom tabs. layouts/navigation.blade.php is no longer used. --}}
        <x-app-shell :title="$title" :bell="$bell">
            @auth
                @if (auth()->user()->must_change_password && ! request()->routeIs('password.change'))
                    <div role="status" class="px-3 pt-2 sm:px-4 lg:px-5">
                        <div class="mx-auto flex max-w-7xl flex-col gap-3 rounded-card border border-accent/30 bg-accent/10 px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
                            <p class="text-sm font-medium text-accent-text">
                                You're using a temporary password. Please change it to keep your account safe.
                            </p>
                            <a
                                href="{{ route('password.change') }}"
                                class="inline-flex min-h-11 shrink-0 items-center justify-center rounded-full bg-button px-4 text-sm font-semibold text-white hover:opacity-90 focus:outline-none focus:ring-2 focus:ring-primary-dark"
                            >
                                Change password
                            </a>
                        </div>
                    </div>
                @endif
            @endauth

            <main id="main" class="flex-1">
                <div class="mx-auto {{ $wide ? 'max-w-[91rem]' : 'max-w-7xl' }} px-5 py-6 sm:px-6 sm:py-8 lg:px-8">
                    @isset($header)
                        <div class="mb-6">
                            {{ $header }}
                        </div>
                    @endisset

                    {{ $slot }}
                </div>
            </main>
        </x-app-shell>

        <x-live-notices />
    </body>
</html>
