{{-- Hero (spec: brain/Features/homepage-immersive.md): the copy sits over the light mixer and the cross (the 3D scene is
     the fixed canvas in welcome.blade.php, shape 0). Without the scene it is plain copy on the page background. --}}
@props(['nextService' => null, 'slots' => []])
{{-- $nextService: null or ['label' => 'SUN 9:00 AM', 'clock' => '9:00 AM', 'live' => bool] from ServiceSchedule::nextOccurrence(). --}}

<section id="top" data-hero aria-labelledby="hero-title" {{ $attributes->class('imm-hero') }}>
    <div class="imm-hero-copy">
        <p class="t-label imm-eyebrow">CH 00 — Church of God · {{ config('ministry.subheader') }}</p>

        @if ($nextService)
            @php($live = $nextService['live'])
            <a data-hero-next data-slots='@json($slots)' data-live-minutes="{{ \App\Support\ServiceSchedule::LIVE_MINUTES }}" data-state="{{ $live ? 'live' : 'next' }}" data-watch-url="{{ config('ministry.livestream_url') }}" @if ($live && config('ministry.livestream_url')) href="{{ config('ministry.livestream_url') }}" target="_blank" rel="noopener noreferrer" @endif class="imm-next t-label">
                <span aria-hidden="true" class="imm-dot" data-hero-next-dot data-state="{{ $live ? 'live' : 'next' }}"></span>
                <span data-hero-next-text>{{ $live ? 'LIVE NOW · '.$nextService['clock'].' SERVICE'.(config('ministry.livestream_url') ? ' · WATCH →' : '') : 'NEXT · '.$nextService['label'] }}</span>
            </a>
        @endif

        {{-- The h1 keeps the full name as plain text; the wordmark is decorative (brain/Decisions/hero-wordmark-fonts.md). --}}
        <h1 id="hero-title" class="sr-only">{{ config('ministry.name') }}</h1>
        <p aria-hidden="true" class="imm-wordmark"><span class="font-logo">COG</span><span class="font-script">Audio</span></p>

        <p class="imm-tagline">{{ config('ministry.tagline') }}</p>

        @if (filled(config('ministry.verse.text')))
            <figure class="imm-hero-verse">
                <blockquote><p>&ldquo;{{ config('ministry.verse.text') }}&rdquo;</p></blockquote>
                @if (filled(config('ministry.verse.reference')))
                    <figcaption class="t-label">{{ config('ministry.verse.reference') }}</figcaption>
                @endif
            </figure>
        @endif
    </div>

    <div data-hero-dock class="imm-hero-dock">
        <p aria-hidden="true" class="imm-readout t-label"><span class="is-on">● 16 CH · Live mix</span><span>Scene 01 · Worship</span></p>
        <div data-hero-cta class="imm-ctas">
            <a href="{{ route('home') }}#join" class="imm-btn is-solid">Join the team</a>
            <a href="{{ route('home') }}#services" class="imm-btn">Service times</a>
        </div>
    </div>
</section>
