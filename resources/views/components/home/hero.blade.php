{{-- CH 00. Console hero (specs: brain/Features/hero-console-story.md, brain/Features/hero-css-console.md). Two themes
     (brain/Features/hero-master-fix.md, C): light is a studio grey, dark is console navy. Colours are hero-* tokens (app.css).
     Visual: the CSS mixing console (home/partials/hero-console) on every size. Phones and tablets: bottom half of the
     hero, no 3D, no scroll story, CTAs over a bottom fade. Desktop (lg and up): text left over a scrim, the console
     behind it; on capable desktops the live Three.js desk (resources/js/home/console-scene.js) fades in over the console
     (hero.js adds .is-3d) and the chapter story pins the hero. When the desk cannot run (reduced motion, save-data, low
     memory, software GPU, failed FPS check) the console stays. The old poster and chapter frames are no longer used.
     Copy: the headline block (always readable) plus four chapter panels for the desktop scroll story (decorative,
     aria-hidden, not shown below lg). Red here is the scoped hero exception
     (brain/Decisions/hero-join-brand-exception.md). --}}
@props(['sundayServices' => 0, 'nextService' => null])
{{-- $nextService: null or ['label' => 'SUN 9:00 AM', 'live' => bool] from ServiceSchedule::nextOccurrence(). --}}

@php
    $glb = file_exists(public_path('models/dlive.glb')) ? asset('models/dlive.glb') : null;
    // Soft edge on the live desk canvas: the 1.6:1 frame never reads as a hard box.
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

    {{-- The CSS console: the visual on every size. Phones and tablets: bottom half of the hero. Desktop: behind the copy,
         from 26% down; it fades out when the live desk is up (.is-3d). --}}
    <x-home.partials.hero-console :label="$nextService['label'] ?? null" />

    {{-- The live desk (desktop only; hidden below lg, where it never runs). Its canvas fades in over the console. The
         loader is a small overlay in the stage corner (never takes layout space), shown only while the 3D loads. --}}
    <div
        data-hero-stage
        @if ($glb) data-glb="{{ $glb }}" @endif
        @if (app()->isLocal()) data-dev-3d @endif
        aria-hidden="true"
        class="hero-stage absolute hidden lg:-z-10 lg:block lg:bottom-36 lg:left-[40%] lg:right-0 lg:top-0"
    >
        <canvas class="block h-full w-full {{ $artMask }}"></canvas>

        <div data-hero-loader hidden class="pointer-events-none absolute lg:bottom-20 lg:left-[44%] lg:right-8">
            <div class="flex items-center gap-3 font-mono text-[10px] uppercase tracking-[0.12em] text-hero-muted">
                <span class="shrink-0">Loading</span>
                <span class="relative h-px flex-1 overflow-hidden bg-hero-line">
                    <span data-hero-meter class="absolute inset-0 origin-left bg-signal"></span>
                </span>
            </div>
        </div>
    </div>

    {{-- Below lg: the console fades into the hero background at the bottom, so the CTAs sit on it. From lg: a left-to-right
         scrim keeps the copy column readable over the console and the desk. --}}
    <div aria-hidden="true" class="hero-fade pointer-events-none absolute inset-0 lg:hidden"></div>
    <div aria-hidden="true" class="hero-sscr pointer-events-none absolute inset-0 hidden lg:block"></div>

    {{-- Copy. Phones and tablets: the text block on top, the pill and CTAs pushed to the bottom (over the console).
         Desktop: all of it centred in the left column. --}}
    <div class="relative z-10 mx-auto flex w-full max-w-7xl flex-1 flex-col px-6 pb-6 pt-[84px] md:px-11 md:pb-9 md:pt-[104px] lg:justify-center lg:px-8 lg:pb-28 lg:pt-24 xl:pt-28">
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

                    {{-- The h1 keeps the full name as plain text for screen readers (hero.js splits its text). The visible
                         wordmark is a text lockup, aria-hidden: "COG" Montserrat 800, "Audio" Allison overlapping and tilted,
                         "MINISTRY" spaced out below (brain/Decisions/hero-wordmark-fonts.md). Sizes: .hero-wordmark in app.css. --}}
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
                            <blockquote class="text-sm italic leading-snug text-hero-body sm:text-base lg:text-lg lg:leading-relaxed">
                                <p>&ldquo;{{ config('ministry.verse.text') }}&rdquo;</p>
                            </blockquote>
                            @if (filled(config('ministry.verse.reference')))
                                <figcaption class="mt-1.5 font-mono text-xs uppercase tracking-[0.12em] text-hero-muted">{{ config('ministry.verse.reference') }}</figcaption>
                            @endif
                        </figure>
                    @endif

                    @if ($nextService)
                        <p class="mt-4 flex items-center gap-2.5 font-mono text-xs uppercase tracking-[0.14em] text-hero-body">
                            <span aria-hidden="true" class="h-2 w-2 shrink-0 rounded-full bg-signal"></span>
                            <span>{{ $nextService['live'] ? 'Live now' : 'Next service' }} &middot; {{ $nextService['label'] }}</span>
                        </p>
                    @endif

                    <p class="mt-6 hidden max-w-xl text-base leading-relaxed text-hero-body lg:block sm:text-lg">
                        We serve our church through sound. Whether you mix, stream, or set up the stage, there is a place for you to serve with us.
                    </p>
                </div>

                {{-- Chapters 1-3: desktop scroll story only (hidden below lg, where there is no story). They sit centred. --}}
                @foreach ($chapters as $chapter)
                    <div data-hero-panel aria-hidden="true" class="hidden flex-col justify-start [grid-area:1/1] lg:invisible lg:flex lg:justify-center">
                        <p class="t-label text-hero-muted">{{ $chapter['label'] }}</p>
                        <p data-hero-line class="hero-chapter-line t-display mt-3 font-semibold tracking-[-0.035em] lg:mt-6">{{ $chapter['line'] }}</p>
                    </div>
                @endforeach

                {{-- Chapter 4, The room: sits right above the shared CTA row. --}}
                <div data-hero-panel aria-hidden="true" class="hidden flex-col justify-start [grid-area:1/1] lg:invisible lg:flex lg:justify-end">
                    <p class="t-label text-hero-muted">CH 04 — The room</p>
                    <p data-hero-line class="hero-chapter-line t-display mt-3 font-semibold tracking-[-0.035em] lg:mt-6">We serve behind the sound.</p>
                    <p class="t-lead mt-5 text-hero-body">Serve with us. Halina at sumama sa amin!</p>
                </div>
            </div>

        </div>

        <div class="mt-auto pt-4 md:max-w-[560px] lg:mt-10 lg:max-w-[460px] lg:pt-0 xl:max-w-[38rem]">
            <p class="hero-pill mb-3 inline-flex max-w-full items-center gap-2 rounded-full border border-hero-line bg-hero-bg/60 px-3 py-1.5 font-mono text-[11px] uppercase tracking-[0.1em] text-hero-body lg:mb-0">
                <span aria-hidden="true" class="h-2 w-2 shrink-0 rounded-full bg-signal"></span>
                <span class="min-w-0">Volunteers needed &mdash; sound, stream, stage</span>
            </p>

            <div data-hero-cta class="hero-cta mt-3 flex w-full flex-col gap-2.5 md:w-auto md:flex-row md:items-center md:gap-4">
                <x-home.join-cta :href="route('join.create')" />
                <x-button :href="route('home').'#services'" variant="hero-outline" :underline="false" class="hero-ghost min-h-12 w-full whitespace-nowrap md:w-auto">See Service Times</x-button>
            </div>
        </div>
    </div>

    {{-- Bottom readout rail: mono channel names, like the scribble strip under a desk's faders. Decorative. --}}
    <div aria-hidden="true" class="relative z-10 hidden border-t border-hero-line bg-hero-bg lg:block">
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

    {{-- Scroll cue: a real link to the next section. Desktop only (below lg the CTAs own the bottom of the hero). --}}
    <a
        href="#about"
        data-hero-cue
        aria-label="Scroll to About"
        class="relative z-10 mx-auto mb-0 mt-12 hidden h-10 w-10 shrink-0 items-center justify-center rounded-console text-hero-body transition-colors duration-200 hover:text-hero-ink focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-hero-ink focus-visible:ring-offset-2 focus-visible:ring-offset-hero-bg motion-safe:animate-nudge lg:absolute lg:inset-x-0 lg:bottom-[3.75rem] lg:mt-0 lg:mb-0 lg:flex"
    >
        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" />
        </svg>
    </a>
</section>
