{{-- CH 00. Console hero (spec: brain/Features/hero-console-story.md). Two themes (brain/Features/hero-master-fix.md, C):
     light is a studio grey with the desk lit by a bright room; dark is console navy. Colours are hero-* tokens (app.css).
     The poster and chapter frames come in a dark and a light render; CSS shows one per theme (.dark on html).
     Background: CSS red/blue streaks, grain and channel hairlines (the look of the cover photo, without its flat console).
     Stage: the live Three.js desk (resources/js/home/console-scene.js) on the right / lower right, blended over the
     background. The poster is a still render of the same desk: it shows with no JS, with reduced motion, and on
     devices that do not run the 3D. It is decorative, so alt is empty.
     Copy: panel 0 (the headline block, always readable) plus four chapter panels for the scroll story on every size
     (decorative, aria-hidden; below lg they crossfade in the same cell as the headline). The CTA row is shared by the
     headline and the last chapter.
     Red here is the scoped hero exception (brain/Decisions/hero-join-brand-exception.md). --}}
@props(['sundayServices' => 0])

@push('head')
    {{-- Below lg the wordmark is above the fold (likely the LCP): preload it there only. Desktop never fetches it. --}}
    @if (file_exists(public_path('images/logo-full-alpha.webp')))
        <link rel="preload" as="image" href="{{ asset('images/logo-full-alpha.webp') }}" type="image/webp" media="(max-width: 1023px)" fetchpriority="high">
    @endif
@endpush

@php
    $glb = file_exists(public_path('models/dlive.glb')) ? asset('models/dlive.glb') : null;
    // Soft edge on the desk art (poster, chapter frames, live canvas): the 1.6:1 frame never reads as a hard box.
    // Written out in full so Tailwind sees every class. Fades the outer ~10% on each side, both themes, all sizes.
    $artMask = '[mask-image:linear-gradient(to_right,transparent,black_10%,black_90%,transparent),linear-gradient(to_bottom,transparent,black_10%,black_90%,transparent)] [-webkit-mask-image:linear-gradient(to_right,transparent,black_10%,black_90%,transparent),linear-gradient(to_bottom,transparent,black_10%,black_90%,transparent)] [mask-composite:intersect] [-webkit-mask-composite:source-in]';
    $chapters = [
        ['label' => 'CH 01 — Power on', 'line' => 'Every Sunday, before the first word is spoken…'],
        ['label' => 'CH 02 — The fader', 'line' => '…someone makes sure it’s heard.'],
        ['label' => 'CH 03 — The mix', 'line' => 'Every voice. Every instrument. In balance.'],
    ];
@endphp

<section data-hero data-home-fx aria-labelledby="hero-title" class="relative isolate flex h-[100svh] flex-col overflow-hidden bg-hero-bg text-hero-ink">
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

    {{-- The desk. Phones and tablets: its own box below the copy (flex-1, takes the rows left over by the copy and
         the chevron). Desktop: the wrapper is display:contents and the stage fills the whole hero, framed to the right.
         The wrapper is not blended; only the stage is (screen), so the contact shadow sits beneath the desk. --}}
    <div class="relative order-last flex min-h-[34svh] flex-1 flex-col md:min-h-[40svh] lg:contents">
        <div aria-hidden="true" class="hero-shadow pointer-events-none absolute inset-x-[14%] bottom-[12%] h-[14%] lg:hidden"></div>

    <div
        data-hero-stage
        @if ($glb) data-glb="{{ $glb }}" @endif
        @if (app()->isLocal()) data-dev-3d @endif
        aria-hidden="true"
        class="hero-stage absolute inset-0 lg:-z-10 lg:inset-auto lg:bottom-36 lg:left-[40%] lg:right-0 lg:top-0"
    >
        {{-- Poster: still render of the same desk at the "Silence" shot (black ground, so it screens onto the
             background like the canvas). One 1600x1000 (1.6:1) frame at every width: the live canvas buffer uses the
             same aspect below lg, so the crossfade swaps two identical framings. Below lg the frame is contained
             (whole frame visible, centred), identical for the canvas (app.css). --}}
        {{-- Poster art: the poster pair and the chapter frames share one wrapper. On a theme change hero.js dips the
             wrapper and swaps the frames, so a light render never shows over the dark hero (or the reverse). --}}
        <div data-hero-art class="pointer-events-none absolute inset-0 {{ $artMask }}">
            {{-- Poster: two renders of the same desk at the "Silence" shot, one per theme (same 1600x1000 framing).
                 CSS shows the light one in light mode and the dark one in dark mode. Neither is lazy: the poster is the
                 LCP image. Known cost: the hidden theme's render is also fetched (display:none does not stop a
                 non-lazy download). A single <picture> per theme would need a class-based source switch; not done here. --}}
            <picture data-hero-poster class="pointer-events-none absolute inset-x-0 bottom-0 top-0 block dark:hidden lg:top-0">
                <source type="image/webp" srcset="{{ asset('images/hero-console-1600-light.webp') }}">
                <img
                    src="{{ asset('images/hero-console-1600-light.jpg') }}"
                    alt=""
                    width="1600"
                    height="1000"
                    fetchpriority="high"
                    decoding="async"
                    class="h-full w-full object-contain object-center lg:object-right-bottom"
                >
            </picture>
            <picture data-hero-poster class="pointer-events-none absolute inset-x-0 bottom-0 top-0 hidden dark:block lg:top-0">
                <source type="image/webp" srcset="{{ asset('images/hero-console-1600.webp') }}">
                <img
                    src="{{ asset('images/hero-console-1600.jpg') }}"
                    alt=""
                    width="1600"
                    height="1000"
                    fetchpriority="high"
                    decoding="async"
                    class="h-full w-full object-contain object-center lg:object-right-bottom"
                >
            </picture>

            {{-- Chapter frames 1-4 (poster mode only): the same 1600x1000 framing as the poster, one per chapter, in both
                 themes. The story (hero.js) crossfades them in order over the poster. No src in the markup: data-src is the
                 dark render, data-src-light the light one; hero.js picks by theme and fetches them after load and idle.
                 A frame is only rendered when both of its files exist. --}}
            <div data-hero-frames aria-hidden="true" class="pointer-events-none absolute inset-0 block">
                @foreach ([1, 2, 3, 4] as $frame)
                    @if (file_exists(public_path("images/hero-ch{$frame}.webp")) && file_exists(public_path("images/hero-ch{$frame}-light.webp")))
                        <img
                            data-hero-frame
                            data-src="{{ asset("images/hero-ch{$frame}.webp") }}"
                            data-src-light="{{ asset("images/hero-ch{$frame}-light.webp") }}"
                            alt=""
                            width="1600"
                            height="1000"
                            decoding="async"
                            class="absolute inset-0 h-full w-full object-contain object-center opacity-0 lg:object-right-bottom"
                        >
                    @endif
                @endforeach
            </div>
        </div>

        <canvas class="block h-full w-full {{ $artMask }}"></canvas>

        {{-- Loader: a small overlay in the bottom-left corner of the stage (never takes layout space). Hidden until
             the 3D work starts (hero.js); without JS it never appears. --}}
        <div data-hero-loader hidden class="pointer-events-none absolute bottom-3 left-5 w-36 sm:left-6 lg:bottom-20 lg:left-[44%] lg:right-8 lg:w-auto">
            <div class="flex items-center gap-3 font-mono text-[10px] uppercase tracking-[0.12em] text-hero-muted">
                <span class="shrink-0">Loading</span>
                <span class="relative h-px flex-1 overflow-hidden bg-hero-line">
                    <span data-hero-meter class="absolute inset-0 origin-left bg-signal"></span>
                </span>
            </div>
        </div>
    </div>
    </div>

    {{-- Desktop scrim: keeps the copy column readable when the camera moves in and the desk fills the frame. --}}
    <div aria-hidden="true" class="pointer-events-none absolute inset-y-0 left-0 hidden w-[62%] bg-gradient-to-r from-hero-bg/95 via-hero-bg/75 to-transparent lg:block"></div>

    {{-- Phones and tablets: the copy sits on top (order-first) and the desk below it. --}}
    <div class="relative z-10 order-first mx-auto flex w-full max-w-7xl flex-none flex-col justify-start px-5 pb-3 pt-20 sm:px-6 md:px-8 lg:flex-1 lg:justify-center lg:px-8 lg:pb-28 lg:pt-24 xl:pt-28">
        <div class="md:max-w-[560px] lg:max-w-[460px] xl:max-w-[38rem]">
            {{-- All panels share one grid cell, so the column keeps the height of the tallest (the headline block). --}}
            <div class="grid">
                <div data-hero-panel data-hero-content class="[grid-area:1/1]">
                    <p class="t-label flex items-center gap-3 text-hero-muted">
                        <span class="relative flex h-2 w-2 shrink-0">
                            <span class="absolute inset-0 rounded-full bg-signal opacity-60 motion-safe:animate-ping"></span>
                            <span class="relative h-2 w-2 rounded-full bg-signal"></span>
                        </span>
                        <span>CH 00 — Church of God · {{ config('ministry.subheader') }}</span>
                    </p>

                    {{-- Phones and tablets: the name is sr-only (screen readers still get "COG Audio Ministry") and the
                         wordmark image shows beside it, aria-hidden. From lg the name is the visible headline. The image is
                         cropped to the wordmark (sizes in em; 1em = the height of "COG", 17.5vw clamped). It is a transparent
                         derivative of the official logo (public/images/logo-full-alpha.webp), so it needs no blend mode. --}}
                    <h1 id="hero-title" data-hero-title class="hero-title t-display break-words font-semibold tracking-[-0.035em] sr-only lg:not-sr-only lg:mt-6 lg:text-[clamp(72px,8vw,110px)] xl:text-[clamp(2.75rem,1.75rem+4.2vw,5.5rem)]">{{ config('ministry.name') }}</h1>

                    <div aria-hidden="true" class="mt-3 lg:hidden">
                        <span class="hero-wordmark relative block h-[2.16em] w-[5em] overflow-hidden">
                            {{-- Lazy on purpose: a display:none image (desktop) is not fetched, so the wordmark file costs nothing there. --}}
                            <img
                                src="{{ asset('images/logo-full-alpha.webp') }}"
                                alt=""
                                width="512"
                                height="512"
                                loading="lazy"
                                decoding="async"
                                class="absolute left-[-1.46em] top-[-2.9em] h-[7.87em] w-[7.87em] max-w-none"
                            >
                        </span>
                        <span class="mt-1 block text-[13px] font-medium uppercase leading-none tracking-[0.35em] text-hero-body">Ministry</span>
                    </div>

                    <p class="hero-tagline t-lead mt-3 font-semibold text-hero-ink lg:mt-5">{{ config('ministry.tagline') }}</p>

                    {{-- Theme verse (from config). Hidden when no verse text is set. Tablets and desktop only; phones read it in About. --}}
                    @if (filled(config('ministry.verse.text')))
                        <figure class="mt-5 hidden max-w-xl border-l border-signal/70 pl-5 md:block lg:mt-7">
                            <blockquote class="text-base italic leading-snug text-hero-body sm:text-lg lg:leading-relaxed">
                                <p>&ldquo;{{ config('ministry.verse.text') }}&rdquo;</p>
                            </blockquote>
                            @if (filled(config('ministry.verse.reference')))
                                <figcaption class="mt-2 font-mono text-xs uppercase tracking-[0.12em] text-hero-muted">{{ config('ministry.verse.reference') }}</figcaption>
                            @endif
                        </figure>
                    @endif

                    <p class="mt-6 hidden max-w-xl text-base leading-relaxed text-hero-body lg:block sm:text-lg">
                        We serve our church through sound. Whether you mix, stream, or set up the stage, there is a place for you to serve with us.
                    </p>
                </div>

                {{-- Chapters 1-3. Below lg they crossfade in the same cell as the headline (opacity, from hero.js), at the
                     top of the copy block; from lg they sit centred, as before. --}}
                @foreach ($chapters as $chapter)
                    <div data-hero-panel aria-hidden="true" class="flex flex-col justify-start [grid-area:1/1] max-lg:opacity-0 lg:invisible lg:flex lg:justify-center">
                        <p class="t-label text-hero-muted">{{ $chapter['label'] }}</p>
                        <p data-hero-line class="hero-chapter-line t-display mt-3 font-semibold tracking-[-0.035em] lg:mt-6">{{ $chapter['line'] }}</p>
                    </div>
                @endforeach

                {{-- Chapter 4, The room: sits right above the shared CTA row. --}}
                <div data-hero-panel aria-hidden="true" class="flex flex-col justify-start [grid-area:1/1] max-lg:opacity-0 lg:invisible lg:flex lg:justify-end">
                    <p class="t-label text-hero-muted">CH 04 — The room</p>
                    <p data-hero-line class="hero-chapter-line t-display mt-3 font-semibold tracking-[-0.035em] lg:mt-6">We serve behind the sound.</p>
                    <p class="t-lead mt-5 text-hero-body">Serve with us. Halina at sumama sa amin!</p>
                </div>
            </div>

            <div data-hero-cta class="hero-cta mt-12 flex w-full flex-col gap-2.5 md:mt-10 md:w-auto lg:mt-14 md:flex-row md:items-center md:gap-4">
                <x-home.join-cta :href="route('join.create')" />
                <x-button :href="route('home').'#services'" variant="hero-outline" :underline="false" class="min-h-12 w-full whitespace-nowrap md:w-auto">See Service Times</x-button>
            </div>
        </div>
    </div>

    {{-- Bottom readout rail: mono channel names, like the scribble strip under a desk's faders. Decorative. --}}
    <div aria-hidden="true" class="relative order-last z-10 hidden border-t border-hero-line lg:block">
        <div class="mx-auto flex max-w-7xl items-center justify-between gap-6 px-6 py-4 font-mono text-[11px] uppercase tracking-[0.14em] text-hero-muted lg:px-8">
            <span>01 Front of house</span>
            <span>02 Monitors</span>
            <span class="hidden md:inline">03 Livestream</span>
            <span class="hidden md:inline">04 Recording</span>
            <span class="hidden md:inline">05 Stage &amp; Patching</span>
            @if ($sundayServices > 0)
                <span class="hidden text-hero-muted lg:inline">{{ $sundayServices }} Sunday {{ \Illuminate\Support\Str::plural('service', $sundayServices) }}</span>
            @endif
        </div>
    </div>

    {{-- Scroll cue: a real link to the next section. Below lg it sits in the flow under the desk (never over it);
         from lg it is absolute at the bottom, as before. --}}
    <a
        href="#about"
        data-hero-cue
        aria-label="Scroll to About"
        class="relative order-last z-10 mx-auto mb-0 mt-12 flex h-10 w-10 shrink-0 items-center justify-center rounded-console text-hero-body transition-colors duration-200 hover:text-hero-ink focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-hero-ink focus-visible:ring-offset-2 focus-visible:ring-offset-hero-bg motion-safe:animate-nudge lg:absolute lg:inset-x-0 lg:bottom-[3.75rem] lg:mt-0 lg:mb-0"
    >
        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" />
        </svg>
    </a>
</section>
