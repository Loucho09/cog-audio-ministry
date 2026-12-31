{{-- Homepage: the immersive 3D design (brain/Features/homepage-immersive.md, brain/Decisions/homepage-immersive-3d.md).
     Each chapter carries data-shape (the 3D shape it morphs to) and data-name (the chapter rail label).
     Old console homepage components (components/home/*, resources/js/home/*) are kept on disk, unused. --}}
@php
    // Chapter numbers follow the chapters that are actually shown (Notices and Team can be hidden).
    $numbered = array_values(array_filter([
        'about', 'churches', 'services', 'hearing', 'what',
        $announcements->isNotEmpty() ? 'notices' : null,
        'gallery',
        $teamMembers->isNotEmpty() ? 'team' : null,
        $memberStories->isNotEmpty() ? 'stories' : null,
        'praise', 'join', 'contact',
    ]));
    $n = fn (string $key) => str_pad((string) (array_search($key, $numbered, true) + 1), 2, '0', STR_PAD_LEFT);
    $hearing = config('ministry.scripture.hearing');
    $praise = config('ministry.verse');
@endphp

@php
    // Search title and snippet (Google). The church names come from the branches table, so nothing here is invented.
    $churchNames = $churches->pluck('name')->all();
    $churchList = count($churchNames) > 1
        ? implode(', ', array_slice($churchNames, 0, -1)).' and '.end($churchNames)
        : ($churchNames[0] ?? 'our churches');
    $searchDescription = \Illuminate\Support\Str::limit('COG Audio Ministry serves the sound, stage, and livestream at '.$churchList.' in Cavite. No experience needed to join the team.', 300, '');
@endphp

@push('structured-data')
    <script type="application/ld+json">{!! \App\Support\StructuredData::encode(\App\Support\StructuredData::site($churches)) !!}</script>
@endpush

<x-immersive.layout
    title="Home"
    full-title="COG Audio Ministry | Church of God Audio Team in Cavite"
    :description="$searchDescription"
>
    <x-immersive.hero :next-service="$nextService" :slots="$nextServiceSlots" />
    <x-immersive.marquee />
    <x-immersive.church />
    <x-immersive.about :n="$n('about')" :services-per-week="$servicesPerWeek" :churches-count="$churches->count()" />

    <x-immersive.churches :n="$n('churches')" :churches="$churches" />
    <x-immersive.services :n="$n('services')" :branch="$branch" :schedule="$schedule" />

    <x-immersive.chapter id="hearing" name="Hearing" shape="3" align="right" labelledby="hearing-title">
        <span class="imm-k imm-mono">{{ $n('hearing') }} &middot; Faith comes from hearing</span>
        <div class="imm-cols imm-end"><div>
        <h2 id="hearing-title">So the message has to be <span class="imm-blue">heard</span>.</h2>
        @if (filled($hearing['text'] ?? null))
            <p class="imm-verse">&ldquo;{{ $hearing['text'] }}&rdquo;</p>
            <span class="imm-ref imm-mono">{{ $hearing['reference'] }}</span>
        @endif
        </div><p>Every song and every sermon travels as sound. If one word is lost, someone in the back row misses it. That is why we serve.</p></div>
    </x-immersive.chapter>

    <x-immersive.what-we-do :n="$n('what')" />
    <x-immersive.notices :n="$n('notices')" :announcements="$announcements" :churches="$churches" />
    <x-immersive.gallery :n="$n('gallery')" :images="$galleryImages" />
    <x-immersive.team :n="$n('team')" :members="$teamMembers" />
    <x-immersive.stories :n="$n('stories')" :stories="$memberStories" />

    <x-immersive.chapter id="praise" name="His praise" shape="10" labelledby="praise-title">
        <span class="imm-k imm-mono">{{ $n('praise') }} &middot; Why we do it</span>
        <div class="imm-cols imm-end"><div>
        <h2 id="praise-title">God is good. <span class="imm-accent">Let it be heard.</span></h2>
        @if (filled($praise['text'] ?? null))
            <p class="imm-verse">&ldquo;{{ $praise['text'] }}&rdquo;</p>
            @if (filled($praise['reference'] ?? null))
                <span class="imm-ref imm-mono">{{ $praise['reference'] }}</span>
            @endif
        @endif
        </div><p>Every fader we move points here. We are not the message. We just make sure nothing gets in its way.</p></div>
    </x-immersive.chapter>

    <x-immersive.join :n="$n('join')" :churches="$churches" :schedule="$schedule" :services="$joinServices ?? null" />
    <x-immersive.contact :n="$n('contact')" />
</x-immersive.layout>
