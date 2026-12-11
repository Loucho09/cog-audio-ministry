@props([
    'transparent' => false,
    // True while the admin preview banner sits above the header: the header moves down by its height.
    'offset' => false,
])

@php
    $hasLogo = file_exists(public_path('images/logo-40.webp'));

    // Join carries the blue signal LED. Labels are mono; hover uses the fader underline, not colour.
    // Each link scrolls to its homepage section (id). Join opens the application form (hero and chips use the same path).
    $links = collect([
        ['label' => 'About', 'id' => 'about'],
        ['label' => 'What we do', 'id' => 'what-we-do'],
        ['label' => 'Services', 'id' => 'services'],
        ['label' => 'Gallery', 'id' => 'gallery'],
        app(\App\Support\HomepageTeam::class)->isVisible() ? ['label' => 'Team', 'id' => 'team'] : null,
        ['label' => 'Join', 'id' => 'join', 'led' => true],
        ['label' => 'Contact', 'id' => 'contact'],
    ])->filter(fn ($link) => (bool) $link)
        // Join: the on-page form on the homepage, the /join page from any other page.
        ->map(fn ($link) => $link + ['href' => $link['id'] === 'join' && ! request()->routeIs('home') ? route('join.create') : route('home').'#'.$link['id']])
        ->values();

    // Guests and admins in "View site" preview get the guest header (Member Login); signed-in users get their
    // name with a menu, and the logo takes them to their own home (App\Support\HomeRedirect), never `/`.
    $user = \App\Support\SitePreview::viewsAsGuest() ? null : auth()->user();
    $homeUrl = $user ? \App\Support\HomeRedirect::url($user) : route('home');
    $initial = $user ? mb_strtoupper(mb_substr(trim($user->name), 0, 1)) : '';
    $top = $offset ? 'top-8 sm:top-9' : 'top-0';

    // Colours follow the header's data-solid state: text-text on a solid bar, white over the transparent hero.
    // The header is the `group`, so these group-data variants apply to every child.
    $linkClasses = 'link-fader relative inline-flex min-h-11 min-w-11 items-center justify-center gap-2 px-1 whitespace-nowrap rounded-sm font-mono text-xs uppercase tracking-[0.12em] text-body transition-colors duration-200 hover:text-text aria-[current=location]:text-text focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-signal group-data-[solid=false]:text-hero-body group-data-[solid=false]:aria-[current=location]:text-hero-ink group-data-[solid=false]:hover:text-hero-ink group-data-[solid=false]:focus-visible:ring-hero-ink';

    $iconButtonClasses = 'inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-console text-text transition-colors duration-200 hover:bg-text/5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-signal group-data-[solid=false]:text-hero-ink group-data-[solid=false]:hover:bg-hero-line/60 group-data-[solid=false]:focus-visible:ring-hero-ink';
@endphp

<header
    class="group z-header w-full transition-[background-color,transform] duration-300 motion-reduce:transition-none max-xl:data-[hide=true]:-translate-y-full data-[solid=true]:bg-background/85 data-[solid=true]:backdrop-blur-md data-[dark=true]:bg-background/70 data-[dark=true]:backdrop-blur-md dark:data-[dark=true]:bg-console/70 {{ $transparent ? 'fixed inset-x-0 '.$top : 'sticky '.$top }}"
    data-solid="{{ $transparent ? 'false' : 'true' }}"
    data-dark="false"
    x-data="{
        open: false,
        lockToken: null,
        transparent: {{ $transparent ? 'true' : 'false' }},
        solid: {{ $transparent ? 'false' : 'true' }},
        dark: false,
        // Below xl the header slides away while reading down and returns on any scroll up. Never while the menu is open,
        // while keyboard focus is inside it, or in admin preview (the banner above would leave a strip of it showing).
        hide: false,
        canHide: {{ $offset ? 'false' : 'true' }},
        lastY: 0,
        lastH: 0,
        ticking: false,
        // One sync per frame at most (scroll fires far more often than the screen paints).
        onScroll() {
            if (this.ticking) return;
            this.ticking = true;
            requestAnimationFrame(() => { this.ticking = false; this.sync(); });
        },
        keyboardFocusInside() {
            const el = document.activeElement;
            return !!el && this.$el.contains(el) && el.matches(':focus-visible');
        },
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
            const y = Math.max(0, window.scrollY);
            const h = window.innerHeight;
            const delta = y - this.lastY;
            // iOS: the address bar growing or shrinking changes the viewport and nudges scrollY; not a real scroll.
            const resized = this.lastH !== 0 && h !== this.lastH;
            this.lastY = y;
            this.lastH = h;
            if (!this.canHide || this.open || y < 80) { this.hide = false; return; }
            if (resized) return;
            if (delta < -4) this.hide = false;
            else if (delta > 4 && !this.keyboardFocusInside()) this.hide = true;
        },
    }"
    x-init="
        sync(); {{ request()->routeIs('home') ? 'spy()' : '' }}
        // Open menu: lock the page behind it (position restored on close) and make it inert, so focus stays in the
        // header and menu; focus moves to the first link. Closed when the wide nav takes over.
        $watch('open', (value) => {
            if (value) {
                lockToken = $scrollLock.lock({ keep: $el });
                $nextTick(() => requestAnimationFrame(() => $refs.firstMenuLink?.focus()));
            } else { $scrollLock.unlock(lockToken); lockToken = null; }
        });
        window.matchMedia('(min-width: 1280px)').addEventListener('change', (e) => { if (e.matches) open = false });
    "
    @scroll.window.passive="onScroll()"
    :data-solid="(solid || open).toString()"
    :data-dark="(dark && !open).toString()"
    :data-hide="(hide && !open).toString()"
    @focusin="if ($event.target.matches(':focus-visible')) hide = false"
    @keydown.escape.window="if (open) { open = false; $refs.menuButton.focus() }"
>
    <div class="mx-auto flex h-16 max-w-7xl items-center justify-between gap-4 px-5 sm:px-6 lg:px-8">

        {{-- Brand --}}
        <a
            href="{{ $homeUrl }}"
            data-brand-link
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

            {{-- Desktop: Member Login for guests; the signed-in user's name with a menu otherwise --}}
            @if ($user)
                <div class="relative hidden xl:block" x-data="{ userMenu: false }" @click.outside="userMenu = false" @keydown.escape.stop="userMenu = false; $refs.userButton.focus()">
                    <button
                        type="button"
                        x-ref="userButton"
                        @click="userMenu = !userMenu"
                        :aria-expanded="userMenu.toString()"
                        aria-haspopup="true"
                        aria-controls="user-menu"
                        data-user-menu-button
                        class="{{ $linkClasses }} !normal-case !tracking-normal"
                    >
                        <span aria-hidden="true" class="flex h-7 w-7 items-center justify-center rounded-full bg-primary/15 font-mono text-xs font-semibold text-text group-data-[solid=false]:bg-hero-chip group-data-[solid=false]:text-hero-ink">{{ $initial }}</span>
                        <span class="max-w-[10rem] truncate font-sans text-sm">{{ $user->name }}</span>
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M6 9l6 6l6 -6" /></svg>
                    </button>
                    <div
                        id="user-menu"
                        x-show="userMenu"
                        x-cloak
                        x-transition.opacity.duration.150ms
                        class="absolute right-0 mt-2 w-48 rounded-console border border-border bg-surface p-1 shadow-sm"
                    >
                        <a href="{{ $homeUrl }}" class="flex min-h-11 items-center rounded-console px-3 font-mono text-xs uppercase tracking-[0.12em] text-body hover:bg-background hover:text-text focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-signal">Dashboard</a>
                        <a href="{{ route('profile.edit') }}" class="flex min-h-11 items-center rounded-console px-3 font-mono text-xs uppercase tracking-[0.12em] text-body hover:bg-background hover:text-text focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-signal">Profile</a>
                        <form method="POST" action="{{ route('logout') }}" data-submit-guard>
                            @csrf
                            <button type="submit" class="flex min-h-11 w-full items-center rounded-console px-3 text-left font-mono text-xs uppercase tracking-[0.12em] text-body hover:bg-background hover:text-text focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-signal">Log out</button>
                        </form>
                    </div>
                </div>
            @else
                {{-- Tablets (md) and up: Member Login sits next to the menu button; phones find it inside the menu. --}}
                <x-site.button :href="route('login')" class="hidden md:inline-flex">Member Login</x-site.button>
            @endif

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

    {{-- Mobile menu: full-screen solid panel below the 4rem header (the header's X closes it). Big links with mono
         channel labels; they rise in one after another (CSS transitions, skipped with reduced motion). --}}
    <div
        id="mobile-menu"
        data-lenis-prevent
        x-show="open"
        x-cloak
        x-transition:enter="transition ease-out duration-150"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        data-menu-panel
        class="{{ $offset ? 'h-[calc(100dvh-6rem)] sm:h-[calc(100dvh-6.25rem)]' : 'h-[calc(100dvh-4rem)]' }} overflow-y-auto overscroll-contain border-t border-border bg-background xl:hidden"
    >
        <nav aria-label="Mobile" class="mx-auto flex min-h-full max-w-7xl flex-col px-5 py-6 sm:px-6">
            <ul class="flex flex-col divide-y divide-border border-y border-border">
                @foreach ($links as $link)
                    <li
                        x-show="open"
                        x-transition:enter="transition ease-out duration-300 motion-reduce:transition-none"
                        x-transition:enter-start="opacity-0 translate-y-3"
                        x-transition:enter-end="opacity-100 translate-y-0"
                        style="transition-delay: {{ 40 + $loop->index * 40 }}ms"
                    >
                        <a
                            href="{{ $link['href'] }}"
                            @if ($loop->first) x-ref="firstMenuLink" @endif
                            @click="open = false"
                            :aria-current="active === '{{ $link['id'] }}' ? 'location' : null"
                            class="flex min-h-14 items-center gap-4 rounded-console px-1 py-2 text-text transition-colors duration-200 hover:text-primary-dark aria-[current=location]:text-primary-dark focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-signal dark:hover:text-primary dark:aria-[current=location]:text-primary"
                        >
                            <span aria-hidden="true" class="t-label w-12 shrink-0 text-muted">CH {{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                            <span class="text-[1.75rem] font-semibold leading-tight tracking-tight">{{ $link['label'] }}</span>
                            @if (! empty($link['led']))<span aria-hidden="true" class="h-2 w-2 rounded-full bg-signal"></span>@endif
                        </a>
                    </li>
                @endforeach
            </ul>

            <div class="mt-auto pt-8">
                @if ($user)
                    <p class="px-4 pb-2 font-mono text-xs uppercase tracking-[0.12em] text-muted">Signed in as <span class="normal-case tracking-normal text-text">{{ $user->name }}</span></p>
                    <div class="grid gap-2">
                        <x-site.button :href="$homeUrl" size="lg" class="w-full">Dashboard</x-site.button>
                        <x-site.button :href="route('profile.edit')" variant="secondary" size="lg" class="w-full">Profile</x-site.button>
                        <form method="POST" action="{{ route('logout') }}" data-submit-guard>
                            @csrf
                            <button type="submit" class="flex min-h-11 w-full items-center justify-center rounded-console px-4 py-3 font-mono text-sm uppercase tracking-[0.12em] text-body hover:bg-surface hover:text-text focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-signal">Log out</button>
                        </form>
                    </div>
                @else
                    <x-site.button :href="route('login')" size="lg" class="w-full">Member Login</x-site.button>
                @endif
            </div>
        </nav>
    </div>
</header>
