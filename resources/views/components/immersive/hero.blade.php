{{-- Chapter 00, the Mixer. The copy sits over the 3D mixing desk of light (scene shape 0) with the cross above it.
     Next service: first paint from the server; resources/js/home/next-service.js refreshes it every minute (Manila time). --}}
@props(['nextService' => null, 'slots' => [], 'church' => null])
{{-- $church: the main branch (or null). Its address shows under the tagline, so people searching for our location find it first. --}}
{{-- $nextService: null or ['label' => 'SUN 9:00 AM', 'clock' => '9:00 AM', 'live' => bool, 'date' => ?string] from ServiceSchedule::nextOccurrence(). --}}

@php
    $watchUrl = config('ministry.livestream_url');
    $verse = config('ministry.hero_verse');
@endphp

<section class="imm-hero" id="top" data-chapter data-name="Mixer" data-shape="0" aria-labelledby="hero-title">
    <div class="imm-hero-copy">
        @if ($nextService)
            @php($live = $nextService['live'])
            <a
                class="imm-k imm-mono"
                data-hero-next
                data-slots='@json($slots)'
                data-live-minutes="{{ \App\Support\ServiceSchedule::LIVE_MINUTES }}"
                data-state="{{ $live ? 'live' : 'next' }}"
                data-watch-url="{{ $watchUrl }}"
                aria-live="polite"
                @if ($live && $watchUrl) href="{{ $watchUrl }}" target="_blank" rel="noopener noreferrer" @endif
            >
                <span class="imm-dot" aria-hidden="true" data-hero-next-dot data-state="{{ $live ? 'live' : 'next' }}"></span>
                <span data-hero-next-text>{{ $live ? 'LIVE NOW · '.$nextService['clock'].' SERVICE'.($watchUrl ? ' · WATCH →' : '') : 'NEXT · '.$nextService['label'].($nextService['date'] ? ' · '.$nextService['date'] : '') }}</span>
            </a>
        @else
            <p class="imm-k imm-mono">Church of God &middot; {{ config('ministry.subheader') }}</p>
        @endif

        {{-- The h1 is the full name as plain text for screen readers; the visible wordmark is aria-hidden
             ("COG" Montserrat 800, "Audio" Allison, brain/Decisions/hero-wordmark-fonts.md). --}}
        <h1 id="hero-title" class="sr-only">{{ config('ministry.name') }}</h1>
        <div class="imm-wm" aria-hidden="true">
            <span class="imm-cog font-logo">COG</span><span class="imm-aud font-script">Audio</span>
        </div>

        <p class="imm-tagline">{{ config('ministry.tagline') }}</p>

        @if (filled($verse['text'] ?? null))
            <figure class="imm-verse-h">
                <blockquote><p>&ldquo;{{ $verse['text'] }}&rdquo;</p></blockquote>
                @if (filled($verse['reference'] ?? null))
                    <figcaption class="imm-mono">{{ $verse['reference'] }}</figcaption>
                @endif
            </figure>
        @endif

        @if (filled($church?->address))
            <address class="imm-where">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s7-6.2 7-12a7 7 0 1 0-14 0c0 5.8 7 12 7 12z"/><circle cx="12" cy="10" r="2.5"/></svg>
                <span><b>{{ $church->name }}</b> &middot; {{ $church->address }}</span>
                @if ($url = $church->directionsUrl())
                    <a href="{{ $url }}" target="_blank" rel="noopener" aria-label="Get directions to {{ $church->name }} (opens in a new tab)">Directions &rarr;</a>
                @endif
                <a href="#churches">All churches</a>
            </address>
        @endif
    </div>

    <div class="imm-hero-dock">
        <div class="imm-readout imm-mono" aria-hidden="true"><span class="imm-on">&#9679; 16 CH &middot; Live mix</span><span>Scene 01 &middot; Worship</span></div>
        <div class="imm-ctas">
            {{-- Join the team: running light + OPEN (owner-approved; stays animated even with reduced motion,
                 brain/Decisions/homepage-immersive-3d.md). Opens the join form (the Join chapter listens for "join:open");
                 no-JS falls back to /join. --}}
            <a class="imm-jbtn" href="{{ route('join.create') }}" data-hero-join x-data @click.prevent="$dispatch('join:open')" aria-haspopup="dialog"><span class="imm-jring" aria-hidden="true"></span><span class="imm-jface" aria-hidden="true"></span><span class="imm-jl"><span class="imm-jopen" aria-hidden="true"><b></b>OPEN</span><span class="imm-jlbl"><span>Join the team</span><span aria-hidden="true">Apply now</span></span></span><svg class="imm-jarrow" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg></a>
            <a class="imm-btn" href="#services">Service times</a>
        </div>
    </div>
</section>
