{{-- One church's public page (ChurchController@show): what the audio team does there, the address, weekly services,
     and links to join and to the other churches. Facts come from the branches and services tables only. --}}
@php
    $city = \App\Support\ChurchPages::city($church);
    $also = \App\Support\ChurchPages::alsoKnownAs($church);
    $directions = $church->safeMapUrl()
        ?? ($church->hasCoordinates() ? 'https://www.google.com/maps/search/?api=1&query='.$church->latitude.','.$church->longitude : null);
    $linkClasses = 'font-semibold text-primary-dark underline underline-offset-2 dark:text-primary';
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
    <article class="mx-auto w-full max-w-4xl px-4 pb-20 pt-32 sm:px-6" data-church-page="{{ $church->slug }}">
        <nav aria-label="Breadcrumb" class="text-sm text-muted">
            <ol class="flex flex-wrap items-center gap-2">
                <li><a href="{{ route('home') }}" class="hover:underline">Home</a></li>
                <li aria-hidden="true">/</li>
                <li><a href="{{ route('churches.index') }}" class="hover:underline">Our churches</a></li>
                <li aria-hidden="true">/</li>
                <li aria-current="page" class="text-text">{{ $church->name }}</li>
            </ol>
        </nav>

        <header class="mt-6 flex items-center gap-5">
            <img src="{{ $church->logoUrl() }}" alt="{{ $church->name }} logo" width="80" height="80" decoding="async" class="h-20 w-20 shrink-0 rounded-full bg-surface object-cover shadow-sm">
            <div class="min-w-0">
                <p class="text-xs font-semibold uppercase tracking-wide text-primary-dark dark:text-primary">{{ $church->is_main ? 'Main church' : 'Church' }}{{ $city ? ' · '.$city.', Cavite' : '' }}</p>
                <h1 class="mt-1 text-3xl font-extrabold tracking-tight text-text sm:text-4xl">{{ $church->name }} Audio Ministry</h1>
            </div>
        </header>

        <p class="mt-6 max-w-2xl text-base text-body">
            The COG Audio Ministry cares for the sound, stage, and livestream at {{ $church->name }}{{ $city ? ' in '.$city.', Cavite' : '' }},
            so worship can be heard and shared by everyone in the room and at home.
            @if ($also)
                <span class="block mt-2 text-sm text-muted">Also known as {{ implode(', ', $also) }}.</span>
            @endif
        </p>

        <div class="mt-10 grid gap-5 sm:grid-cols-2">
            <section class="rounded-2xl border border-border bg-surface p-6 shadow-sm" aria-labelledby="church-where">
                <h2 id="church-where" class="text-lg font-bold text-text">Where we are</h2>
                @if (filled($church->address))
                    <address class="mt-3 text-sm not-italic text-body">{{ $church->address }}</address>
                @else
                    <p class="mt-3 text-sm text-muted">Address to be added.</p>
                @endif
                <div class="mt-5 flex flex-wrap gap-2">
                    @if ($directions)
                        <x-site.button :href="$directions" target="_blank" rel="noopener">Get directions</x-site.button>
                    @endif
                    @if ($church->safeFacebookUrl())
                        <x-site.button variant="secondary" :href="$church->safeFacebookUrl()" target="_blank" rel="noopener">Facebook page</x-site.button>
                    @endif
                </div>
            </section>

            <section class="rounded-2xl border border-border bg-surface p-6 shadow-sm" aria-labelledby="church-services">
                <h2 id="church-services" class="text-lg font-bold text-text">Weekly services</h2>
                @if ($services->isEmpty())
                    <p class="mt-3 text-sm text-muted">Service times will be listed soon.</p>
                @else
                    <ul class="mt-3 divide-y divide-border text-sm" role="list">
                        @foreach ($services as $service)
                            <li class="flex flex-wrap justify-between gap-2 py-2">
                                <span class="font-semibold text-text">{{ $service['name'] }}</span>
                                <span class="text-body">{{ $service['day'] }}s, {{ $service['time'] }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>

        <section class="mt-10 rounded-2xl border border-border bg-surface p-6 shadow-sm" aria-labelledby="church-join">
            <h2 id="church-join" class="text-lg font-bold text-text">Serve with the audio team at {{ $church->name }}</h2>
            <p class="mt-2 text-sm text-body">Sound, stage, and livestream. No experience needed. Pick what interests you and we will teach you the rest.</p>
            <div class="mt-5 flex flex-wrap gap-2">
                <x-site.button :href="route('join.create')">Apply to join</x-site.button>
                <x-site.button variant="secondary" :href="route('serve')">Ways to serve</x-site.button>
            </div>
        </section>

        @if ($others->isNotEmpty())
            <nav class="mt-10" aria-labelledby="church-others">
                <h2 id="church-others" class="text-lg font-bold text-text">Our other churches</h2>
                <ul class="mt-3 flex flex-wrap gap-x-6 gap-y-2 text-sm" role="list">
                    @foreach ($others as $other)
                        <li><a href="{{ route('churches.show', $other) }}" class="{{ $linkClasses }}">{{ $other->name }}</a></li>
                    @endforeach
                    <li><a href="{{ route('churches.index') }}" class="{{ $linkClasses }}">All churches</a></li>
                </ul>
            </nav>
        @endif
    </article>
</x-public-layout>
