{{-- One church's public page (ChurchController@show): what the audio team does there, the address, weekly services,
     and links to join and to the other churches. Facts come from the branches and services tables only. --}}
@php
    $city = \App\Support\ChurchPages::city($church);
    $also = \App\Support\ChurchPages::alsoKnownAs($church);
    $directions = $church->safeMapUrl()
        ?? ($church->hasCoordinates() ? 'https://www.google.com/maps/search/?api=1&query='.$church->latitude.','.$church->longitude : null);
    $facebook = $church->safeFacebookUrl();
    $hasWhere = filled($church->address) || $directions || $facebook;
@endphp

@push('structured-data')
    <script type="application/ld+json">{!! \App\Support\StructuredData::encode(\App\Support\StructuredData::church($church)) !!}</script>
    <script type="application/ld+json">{!! \App\Support\StructuredData::encode(\App\Support\StructuredData::breadcrumbs([
        ['Home', route('home')],
        ['Our churches', route('churches.index')],
        [$church->name, route('churches.show', $church)],
    ])) !!}</script>
@endpush

<x-public-layout
    :title="\App\Support\ChurchPages::title($church)"
    :description="\App\Support\ChurchPages::description($church)"
    :transparent-nav="false"
>
    <article class="imm imm-page" data-church-page="{{ $church->slug }}">
        <nav class="imm-crumbs imm-mono" aria-label="Breadcrumb">
            <ol>
                <li><a href="{{ route('home') }}">Home</a></li>
                <li aria-hidden="true">/</li>
                <li><a href="{{ route('churches.index') }}">Our churches</a></li>
                <li aria-hidden="true">/</li>
                <li aria-current="page"><span id="church-name">{{ $church->name }}</span></li>
            </ol>
        </nav>

        <x-immersive.page-head
            :kicker="($church->is_main ? 'Main church' : 'Church').($city ? ' · '.$city.', Cavite' : '')"
            :title="$church->name.' Audio Ministry'"
            :lead="'The COG Audio Ministry cares for the sound, stage, and livestream at '.$church->name.($city ? ' in '.$city.', Cavite' : '').', so worship can be heard and shared by everyone in the room and at home.'"
        >
            <x-slot:aside>
                <img class="imm-church-logo" src="{{ $church->logoUrl() }}" alt="{{ $church->name }} logo" width="160" height="160" decoding="async">
            </x-slot:aside>
        </x-immersive.page-head>

        @if ($also)
            <p class="imm-church-also">Also known as {{ implode(', ', $also) }}.</p>
        @endif

        @if ($hasWhere || $services->isNotEmpty())
            <div @class(['imm-church-split', 'imm-church-split-two' => $hasWhere && $services->isNotEmpty()]) data-imm-enter>
                @if ($hasWhere)
                    <section class="imm-church-where" aria-labelledby="church-where">
                        <h2 id="church-where">Where we are</h2>
                        @if (filled($church->address))
                            <address>{{ $church->address }}</address>
                        @endif
                        @if ($directions || $facebook)
                            <div class="imm-church-actions">
                                @if ($directions)
                                    <a class="imm-btn imm-solid" id="church-directions" aria-labelledby="church-directions church-name" href="{{ $directions }}" target="_blank" rel="noopener">Get directions</a>
                                @endif
                                @if ($facebook)
                                    <a class="imm-btn" id="church-facebook" aria-labelledby="church-facebook church-name" href="{{ $facebook }}" target="_blank" rel="noopener">Facebook page</a>
                                @endif
                            </div>
                        @endif
                    </section>
                @endif

                @if ($services->isNotEmpty())
                    <section aria-labelledby="church-services">
                        <h2 id="church-services">Weekly services</h2>
                        <ul class="imm-church-times" role="list">
                            @foreach ($services as $service)
                                <li>
                                    <b>{{ $service['name'] }}</b>
                                    <span class="imm-mono">{{ $service['day'] }}s, {{ $service['time'] }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif
            </div>
        @endif

        <section class="imm-church-block" aria-labelledby="church-join" data-imm-enter>
            <h2 id="church-join">Serve with the audio team at {{ $church->name }}</h2>
            <p>Sound, stage, and livestream. No experience needed. Pick what interests you and we will teach you the rest.</p>
            <div class="imm-church-actions">
                <a class="imm-btn imm-solid" href="{{ route('join.create') }}">Apply to join</a>
                <a class="imm-btn" href="{{ route('serve') }}">Ways to serve</a>
            </div>
        </section>

        @if ($others->isNotEmpty())
            <nav class="imm-church-block imm-church-text" aria-labelledby="church-others" data-imm-enter>
                <h2 id="church-others">Our other churches</h2>
                <ul class="imm-church-others" role="list">
                    @foreach ($others as $other)
                        <li><a href="{{ route('churches.show', $other) }}">{{ $other->name }}</a></li>
                    @endforeach
                    <li><a href="{{ route('churches.index') }}">All churches</a></li>
                </ul>
            </nav>
        @endif
    </article>
</x-public-layout>
