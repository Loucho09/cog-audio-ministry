@props(['transparent' => false])

@php
    $hasLogo = file_exists(public_path('images/logo-40.webp'));

    // Join carries the blue signal LED. Labels are mono; hover uses the fader underline, not colour.
    // Each link scrolls to its homepage section (id). Join opens the application form (hero and chips use the same path).
    $links = collect([
        ['label' => 'About', 'id' => 'about'],
        ['label' => 'What we do', 'id' => 'what-we-do'],
        ['label' => 'Services', 'id' => 'services'],
        ['label' => 'Gallery', 'id' => 'gallery'],
        config('ministry.show_team') ? ['label' => 'Team', 'id' => 'team'] : null,
        ['label' => 'Join', 'id' => 'join', 'led' => true],
        ['label' => 'Contact', 'id' => 'contact'],
    ])->filter(fn ($link) => (bool) $link)
        // Join: the on-page form on the homepage, the /join page from any other page.
        ->map(fn ($link) => $link + ['href' => $link['id'] === 'join' && ! request()->routeIs('home') ? route('join.create') : route('home').'#'.$link['id']])
        ->values();

    $authUrl = auth()->check() ? route('dashboard') : route('login');
    $authLabel = auth()->check() ? 'Dashboard' : 'Member Login';

    // Colours follow the header's data-solid state: text-text on a solid bar, white over the transparent hero.
    // The header is the `group`, so these group-data variants apply to every child.
    $linkClasses = 'link-fader relative inline-flex min-h-11 min-w-11 items-center justify-center gap-2 px-1 whitespace-nowrap rounded-sm font-mono text-xs uppercase tracking-[0.12em] text-body transition-colors duration-200 hover:text-text aria-[current=location]:text-text focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-signal group-data-[solid=false]:text-hero-body group-data-[solid=false]:aria-[current=location]:text-hero-ink group-data-[solid=false]:hover:text-hero-ink group-data-[solid=false]:focus-visible:ring-hero-ink';

    $iconButtonClasses = 'inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-console text-text transition-colors duration-200 hover:bg-text/5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-signal group-data-[solid=false]:text-hero-ink group-data-[solid=false]:hover:bg-hero-line/60 group-data-[solid=false]:focus-visible:ring-hero-ink';
@endphp

<header
    class="group z-header w-full border-b border-transparent transition-[background-color,border-color] duration-300 data-[solid=true]:border-border data-[solid=true]:bg-background/85 data-[solid=true]:backdrop-blur-md data-[dark=true]:border-border data-[dark=true]:bg-background/70 data-[dark=true]:backdrop-blur-md dark:data-[dark=true]:border-white/10 dark:data-[dark=true]:bg-console/70 {{ $transparent ? 'fixed inset-x-0 top-0' : 'sticky top-0' }}"
    data-solid="{{ $transparent ? 'false' : 'true' }}"
    data-dark="false"
    x-data="{
        open: false,
        lockToken: null,
        transparent: {{ $transparent ? 'true' : 'false' }},
        solid: {{ $transparent ? 'false' : 'true' }},
        dark: false,
        active: '',
        // Scroll-spy: the section crossing a band just above the middle of the screen is the active link.
        spy() {
            const els = {{ \Illuminate\Support\Js::from($links->pluck('id')) }}.map((id) => document.getElementById(id)).filter(Boolean);
            if (!els.length || !('IntersectionObserver' in window)) return;
            const seen = new Set();
            const io = new IntersectionObserver((entries) => {
                entries.forEach((e) => (e.isIntersecting ? seen.add(e.target.id) : seen.delete(e.target.id)));
                this.active = (els.find((el) => seen.has(el.id)) || {}).id || '';
            }, { rootMargin: '-35% 0px -55% 0px' });
            els.forEach((el) => io.observe(el));
        },
        sync() {
            const scrolled = window.scrollY > 24;
            // Over the dark hero (pinned or still in view) the bar stays dark; the light bar starts only after leaving it.
            const hero = document.querySelector('[data-hero]');
            const inHero = hero ? hero.getBoundingClientRect().bottom > 64 : false;
            this.solid = !this.transparent || (scrolled && !inHero);
            this.dark = this.transparent && scrolled && inHero;
        },
    }"
    x-init="
        sync(); {{ request()->routeIs('home') ? 'spy()' : '' }}
        // Open menu: lock the page behind it (position restored on close). Closed when the wide nav takes over.
        $watch('open', (value) => { if (value) lockToken = $scrollLock.lock(); else { $scrollLock.unlock(lockToken); lockToken = null; } });
        window.matchMedia('(min-width: 1280px)').addEventListener('change', (e) => { if (e.matches) open = false });
    "
    @scroll.window="sync()"
    :data-solid="(solid || open).toString()"
    :data-dark="(dark && !open).toString()"
    @keydown.escape.window="if (open) { open = false; $refs.menuButton.focus() }"
>
    <div class="mx-auto flex h-16 max-w-7xl items-center justify-between gap-4 px-5 sm:px-6 lg:px-8">

        {{-- Brand --}}
        <a
            href="{{ route('home') }}"
            class="flex min-h-11 min-w-0 flex-1 items-center gap-3 rounded-sm transition-opacity duration-200 hover:opacity-80 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-signal"
        >
            @if ($hasLogo)
                <img
                    src="{{ asset('images/logo-40.webp') }}"
                    srcset="{{ asset('images/logo-40.webp') }} 1x, {{ asset('images/logo-80.webp') }} 2x, {{ asset('images/logo-120.webp') }} 3x"
                    alt=""
                    width="40"
                    height="40"
                    class="h-10 w-10 shrink-0 rounded-full object-contain"
                >
            @else
                {{-- Placeholder until public/images/logo.png is added --}}
                <span
                    aria-hidden="true"
                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-primary-dark text-xs font-semibold tracking-wide text-white"
                >COG</span>
            @endif

            <span class="min-w-0 leading-tight">
                <span class="block truncate text-[0.8125rem] font-bold tracking-tight text-text group-data-[solid=false]:text-hero-ink sm:text-base">{{ config('ministry.name') }}</span>
                <span class="block truncate font-mono text-[0.6875rem] uppercase tracking-[0.12em] text-muted group-data-[solid=false]:text-hero-muted">{{ config('ministry.subheader') }}</span>
            </span>
        </a>

        <div class="flex shrink-0 items-center gap-3 xl:gap-5">

            {{-- Desktop links (xl and up: seven labels need the room) --}}
            <nav aria-label="Main" class="hidden shrink-0 xl:block">
                <ul class="flex items-center gap-4 xl:gap-6">
                    @foreach ($links as $link)
                        <li>
                            <a href="{{ $link['href'] }}" class="{{ $linkClasses }}" :aria-current="active === '{{ $link['id'] }}' ? 'location' : null">
                                {{ $link['label'] }}
                                @if (! empty($link['led']))
                                    <span aria-hidden="true" class="h-1.5 w-1.5 rounded-full bg-signal"></span>
                                @endif
                            </a>
                        </li>
                    @endforeach
                </ul>
            </nav>

            {{-- Desktop auth button --}}
            <x-site.button :href="$authUrl" class="hidden xl:inline-flex">{{ $authLabel }}</x-site.button>

            {{-- Light/dark theme toggle (all screen sizes). The saved choice is applied early by the layout's head script. --}}
            <x-site.theme-toggle />

            {{-- Mobile menu toggle --}}
            <button
                type="button"
                x-ref="menuButton"
                @click="open = !open"
                :aria-expanded="open.toString()"
                aria-controls="mobile-menu"
                aria-label="Toggle navigation menu"
                class="{{ $iconButtonClasses }} xl:hidden"
            >
                <svg x-show="!open" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5M3.75 17.25h16.5" />
                </svg>
                <svg x-show="open" x-cloak class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>
    </div>

    {{-- Menu backdrop: dims and blocks the page below the header while the menu is open; a tap closes the menu.
         Teleported to <body>: the solid header uses backdrop-filter, which would make it the box of a fixed child. --}}
    <template x-teleport="body">
        <div x-show="open" x-cloak x-transition.opacity.duration.150ms @click="open = false" @touchmove.prevent aria-hidden="true" data-menu-backdrop class="fixed inset-0 z-menu-backdrop bg-slate-900/40 dark:bg-slate-950/70 xl:hidden"></div>
    </template>

    {{-- Mobile menu: always a solid surface panel, sized to the viewport below the 4rem header. --}}
    <div
        id="mobile-menu"
        data-lenis-prevent
        x-show="open"
        x-cloak
        x-transition:enter="transition ease-out duration-150"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        class="max-h-[calc(100dvh-4rem)] overflow-y-auto overscroll-contain border-t border-border bg-background xl:hidden"
    >
        <nav aria-label="Mobile" class="mx-auto max-w-7xl px-5 py-4 sm:px-6">
            <ul class="flex flex-col gap-1">
                @foreach ($links as $link)
                    <li>
                        <a
                            href="{{ $link['href'] }}"
                            @click="open = false"
                            :aria-current="active === '{{ $link['id'] }}' ? 'location' : null"
                            class="flex min-h-11 items-center gap-2 rounded-console px-4 py-3.5 font-mono text-sm uppercase tracking-[0.12em] text-body transition-colors duration-200 hover:bg-surface aria-[current=location]:bg-primary/10 aria-[current=location]:text-text focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-signal"
                        >{{ $link['label'] }}@if (! empty($link['led']))<span aria-hidden="true" class="h-1.5 w-1.5 rounded-full bg-signal"></span>@endif</a>
                    </li>
                @endforeach
            </ul>

            <div class="mt-4 border-t border-border pt-4">
                <x-site.button :href="$authUrl" size="lg" class="w-full">{{ $authLabel }}</x-site.button>
            </div>
        </nav>
    </div>
</header>
