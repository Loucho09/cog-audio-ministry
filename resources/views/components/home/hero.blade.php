{{-- CH 00. Console hero (spec: brain/Features/hero-controllable-console.md). Two themes (light studio grey, dark navy);
     colours are hero-* tokens (app.css) and the console's own tokens (console.css).
     Phones and tablets: one screen, a flex column: copy (top, no vertical centring), the controllable console filling the
     leftover height (fit-to-height in resources/js/console/ui.js), then the volunteers chip and the CTAs.
     Desktop (lg and up): copy and CTAs in the left column, the console full-bleed behind and to the right, fading on every
     edge. The 3D desk stage stays switched off (DESK_3D in hero.js). Red and amber here are the scoped hero exception. --}}
@props(['nextService' => null, 'slots' => []])
{{-- $nextService: null or ['label' => 'SUN 9:00 AM', 'live' => bool] from ServiceSchedule::nextOccurrence(). --}}

@php
    $glb = file_exists(public_path('models/dlive.glb')) ? asset('models/dlive.glb') : null;
    // Soft edge on the live desk canvas (switched off for now): written out in full so Tailwind sees every class.
    $artMask = '[mask-image:linear-gradient(to_right,transparent,black_10%,black_90%,transparent),linear-gradient(to_bottom,transparent,black_10%,black_90%,transparent)] [-webkit-mask-image:linear-gradient(to_right,transparent,black_10%,black_90%,transparent),linear-gradient(to_bottom,transparent,black_10%,black_90%,transparent)] [mask-composite:intersect] [-webkit-mask-composite:source-in]';
@endphp

<section data-hero data-home-fx aria-labelledby="hero-title" class="relative isolate flex h-screen h-[100svh] flex-col overflow-hidden bg-hero-bg text-hero-ink lg:justify-center">
    {{-- Background: two red streaks from the top right, one blue from the lower left, grain, channel hairlines. --}}
    <div aria-hidden="true" class="pointer-events-none absolute inset-0 -z-20 overflow-hidden">
        <span class="hero-streak hero-streak-red"></span>
        <span class="hero-streak hero-streak-red-thin"></span>
        <span class="hero-streak hero-streak-blue"></span>
        <span class="hero-grain absolute inset-0"></span>
        <div class="absolute inset-0 hidden lg:block">
            <div class="mx-auto grid h-full max-w-7xl grid-cols-12 border-r border-hero-grid px-8">
                @for ($i = 0; $i < 12; $i++)
                    <span class="border-l border-hero-grid"></span>
                @endfor
            </div>
        </div>
    </div>

    {{-- The live desk (desktop only; hidden below lg, where it never runs). Switched off for now (DESK_3D in hero.js). --}}
    <div
        data-hero-stage
        @if ($glb) data-glb="{{ $glb }}" @endif
        @if (app()->isLocal()) data-dev-3d @endif
        aria-hidden="true"
        class="hero-stage absolute hidden lg:-z-10 lg:block lg:bottom-36 lg:left-[40%] lg:right-0 lg:top-0"
    >
        <canvas class="block h-full w-full {{ $artMask }}"></canvas>
    </div>

    {{-- Copy. Phones and tablets: top of the column, tight 4-6px rhythm (console.css). Desktop: the left column. --}}
    <div class="hero-copy relative z-10 mx-auto w-full max-w-7xl flex-none px-5 pt-[68px] md:px-11 md:pt-[96px] lg:px-8 lg:pt-0">
        <div data-hero-content class="md:max-w-[560px] lg:max-w-[420px] xl:max-w-[470px] min-[1440px]:max-w-[560px]">
            <p class="hero-eyebrow t-label flex items-center gap-3 uppercase text-hero-muted">
                <span class="relative flex h-2 w-2 shrink-0">
                    <span class="absolute inset-0 rounded-full bg-signal opacity-60 motion-safe:animate-ping"></span>
                    <span class="relative h-2 w-2 rounded-full bg-signal"></span>
                </span>
                <span>CH 00 — Church of God · {{ config('ministry.subheader') }}</span>
            </p>

            {{-- The h1 keeps the full name as plain text for screen readers. The visible wordmark is a text lockup,
                 aria-hidden: "COG" Montserrat 800, "Audio" Allison overlapping and tilted, "MINISTRY" spaced out below
                 (brain/Decisions/hero-wordmark-fonts.md). Sizes: .hero-wordmark in app.css, phones in console.css. --}}
            <h1 id="hero-title" data-hero-title class="sr-only">{{ config('ministry.name') }}</h1>

            <div aria-hidden="true" class="hero-wordmark">
                <div class="hero-wordmark-box">
                    <span class="hero-wordmark-cog block font-logo font-extrabold text-hero-ink">COG</span>
                    <span class="hero-wordmark-audio block font-script text-hero-body">Audio</span>
                </div>
                <span class="hero-wordmark-ministry block text-hero-body">Ministry</span>
            </div>

            <p class="hero-tagline t-lead mt-3 font-semibold text-hero-ink lg:mt-5">{{ config('ministry.tagline') }}</p>

            {{-- Theme verse (from config), all sizes. Hidden when no verse text is set. --}}
            @if (filled(config('ministry.verse.text')))
                <figure class="hero-verse mt-3 max-w-xl border-l-2 border-signal/70 pl-4 md:mt-5 md:pl-5 lg:mt-7">
                    <blockquote class="text-base italic leading-snug text-hero-body lg:text-lg lg:leading-relaxed">
                        <p>&ldquo;{{ config('ministry.verse.text') }}&rdquo;</p>
                    </blockquote>
                    @if (filled(config('ministry.verse.reference')))
                        <figcaption class="mt-1.5 font-mono text-xs uppercase tracking-[0.12em] text-hero-muted">{{ config('ministry.verse.reference') }}</figcaption>
                    @endif
                </figure>
            @endif

            @if ($nextService)
                @php($live = $nextService['live'])
                <a data-hero-next data-slots='@json($slots)' data-live-minutes="{{ \App\Support\ServiceSchedule::LIVE_MINUTES }}" data-state="{{ $live ? 'live' : 'next' }}" data-watch-url="{{ config('ministry.livestream_url') }}" @if ($live && config('ministry.livestream_url')) href="{{ config('ministry.livestream_url') }}" target="_blank" rel="noopener noreferrer" @endif class="mt-2 flex min-h-11 w-fit items-center gap-2.5 whitespace-nowrap font-mono text-xs uppercase tracking-[0.14em] text-hero-body lg:mt-6">
                    <span aria-hidden="true" class="h-2 w-2 shrink-0 rounded-full bg-signal data-[state=live]:bg-live-dot motion-safe:data-[state=live]:animate-pulse" data-hero-next-dot data-state="{{ $live ? 'live' : 'next' }}"></span>
                    <span data-hero-next-text>{{ $live ? 'LIVE NOW · '.$nextService['clock'].' SERVICE'.(config('ministry.livestream_url') ? ' · WATCH →' : '') : 'NEXT · '.$nextService['label'] }}</span>
                </a>
            @endif
        </div>
    </div>

    {{-- The controllable console: fills the leftover height below lg; behind and right of the copy from lg. --}}
    <x-hero.console />

    {{-- Dock: the volunteers chip and the CTAs. Phones: full width under the console. Desktop: under the copy. --}}
    <div data-hero-dock class="hero-dock relative z-10 mx-auto w-full max-w-7xl flex-none px-5 pb-4 md:px-11 md:pb-9 lg:px-8 lg:pb-0 lg:pt-10">
        <div class="md:max-w-[560px] lg:max-w-[420px] xl:max-w-[470px] min-[1440px]:max-w-[560px]">
            {{-- Links to the volunteers section (smooth scroll: index.js). Visible text is the short line at every size. --}}
            {{-- One nowrap row: the volunteers chip and the console challenge pill (filled by resources/js/console/meters.js). --}}
            <div class="hero-chips mb-2 flex flex-nowrap items-center gap-1.5 md:gap-2 md:mb-3 lg:mb-4">
                <a href="#join" class="hero-pill inline-flex min-h-11 min-w-0 items-center gap-1.5 overflow-hidden whitespace-nowrap rounded-full border border-hero-line bg-hero-bg/60 px-2.5 py-1.5 md:gap-2 md:px-3 font-mono text-[10px] uppercase tracking-[0.04em] md:text-[11px] md:tracking-[0.1em] text-hero-body focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-signal focus-visible:ring-offset-2 focus-visible:ring-offset-hero-bg">
                    <span aria-hidden="true" class="h-2 w-2 shrink-0 rounded-full bg-signal"></span>
                    <span class="min-w-0 truncate md:hidden">Volunteers needed</span>
                    {{-- The challenge pill shares this row, so the roles stay for screen readers only (they fit nowhere beside it). --}}
                    <span class="hidden min-w-0 truncate md:inline">Volunteers needed<span class="sr-only"> &mdash; sound, stream, stage</span></span>
                </a>
                <p class="cx-chal inline-flex min-h-8 shrink-0 items-center whitespace-nowrap rounded-full border border-hero-line bg-hero-bg/60 px-2 py-1 font-mono text-[9px] md:px-2.5 tracking-normal text-hero-body md:tracking-[0.06em]" data-cx-challenge data-role="challenge">CHALLENGE · Make the pastor clear</p>
            </div>

            <div data-hero-cta class="hero-cta flex w-full flex-col gap-2.5 md:w-auto md:flex-row md:items-center md:gap-4">
                <x-home.join-cta :href="route('home').'#join'" />
                <x-button :href="route('home').'#services'" variant="hero-outline" :underline="false" class="hero-ghost min-h-12 w-full whitespace-nowrap md:w-auto"><span class="hero-ghost-see">See</span> Service Times</x-button>
            </div>
        </div>
    </div>

    {{-- Scroll cue: a real link to the next section. Desktop only (below lg the CTAs own the bottom of the hero). --}}
    <a
        href="#about"
        data-hero-cue
        aria-label="Scroll to About"
        class="relative z-10 mx-auto mb-0 mt-12 hidden h-10 w-10 shrink-0 items-center justify-center rounded-console text-hero-body transition-colors duration-200 hover:text-hero-ink focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-hero-ink focus-visible:ring-offset-2 focus-visible:ring-offset-hero-bg motion-safe:animate-nudge lg:absolute lg:inset-x-0 lg:bottom-6 lg:mt-0 lg:mb-0 lg:flex"
    >
        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" />
        </svg>
    </a>
</section>
