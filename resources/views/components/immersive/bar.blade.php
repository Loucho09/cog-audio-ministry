{{-- The public header: homepage (home=true: in-page #top and #join, turns solid on scroll) and every inner public page. --}}
@props(['home' => false])

@php
    $siteName = config('ministry.name');

    $links = collect([
        ['label' => 'About', 'id' => 'about'],
        ['label' => 'What we do', 'id' => 'what-we-do'],
        ['label' => 'Services', 'id' => 'services'],
        ['label' => 'Churches', 'id' => 'churches'],
        ['label' => 'Gallery', 'id' => 'gallery'],
        app(\App\Support\HomepageTeam::class)->isVisible() ? ['label' => 'Team', 'id' => 'team'] : null,
        ['label' => 'Contact', 'id' => 'contact'],
    ])->filter()->values();

    // Inner pages show the guest header to guests and to admins in site preview (App\Support\SitePreview).
    $user = $home || ! \App\Support\SitePreview::viewsAsGuest() ? auth()->user() : null;
    $userHome = $user ? \App\Support\HomeRedirect::url($user) : null;
@endphp

<header class="imm-bar{{ $home ? '' : ' imm-solid-bar' }}" data-imm-bar>
    <a class="imm-brand" href="{{ $home ? '#top' : $userHome ?? route('home') }}" aria-label="{{ $siteName }} {{ config('ministry.subheader') }} home"@if (! $home) data-brand-link @endif>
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
        <x-site.theme-toggle class="imm-pill imm-ic" :data-imm-theme-switch="$home" />
        @if (! $home && $user)
            <a class="imm-pill imm-md-up" href="{{ $userHome }}">Dashboard</a>
        @else
            <a class="imm-pill imm-md-up" href="{{ route('login') }}">{{ __('auth.log_in') }}</a>
        @endif
        <a class="imm-pill imm-solid imm-md-up" href="{{ $home ? '#join' : route('join.create') }}"@if (request()->routeIs('join.create')) aria-current="page" @endif>Join</a>
        {{-- Phones (below md): one solid pill to sign in; the hero's "Join the team" card stays the join entry point.
             Signed in (on `/` only admins in site preview): their home (App\Support\HomeRedirect). --}}
        @if ($user)
            <a class="imm-pill imm-solid imm-md-down" href="{{ $userHome }}" data-imm-mobile-account>Dashboard</a>
        @else
            <a class="imm-pill imm-solid imm-md-down" href="{{ route('login') }}" data-imm-mobile-account>{{ __('auth.log_in') }}</a>
        @endif
    </div>
</header>
