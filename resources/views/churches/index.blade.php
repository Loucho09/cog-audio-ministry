{{-- Public list of the churches the ministry serves (ChurchController@index), one card per branch, each linking to its page. --}}
@push('structured-data')
    <script type="application/ld+json">{!! \App\Support\StructuredData::encode(\App\Support\StructuredData::breadcrumbs([
        ['Home', route('home')],
        ['Our churches', route('churches.index')],
    ])) !!}</script>
@endpush

<x-public-layout
    title="Our churches in Cavite"
    description="The COG Audio Ministry serves the sound, stage, and livestream at {{ $churches->pluck('name')->join(', ', ' and ') ?: 'our churches' }} in Cavite. Find each church's address and service times."
    :transparent-nav="false"
>
    <section class="mx-auto w-full max-w-5xl px-4 pb-20 pt-32 sm:px-6">
        <h1 class="text-3xl font-extrabold tracking-tight text-text sm:text-4xl">Our churches</h1>
        <p class="mt-4 max-w-2xl text-base text-body">
            The COG Audio Ministry serves the sound, stage, and livestream at these Church of God churches in Cavite. One team, serving together.
        </p>

        @if ($churches->isEmpty())
            <p class="mt-10 text-body">Churches will be listed soon.</p>
        @else
            <ul class="mt-10 grid gap-5 sm:grid-cols-2" role="list">
                @foreach ($churches as $church)
                    <li class="flex flex-col rounded-2xl border border-border bg-surface p-6 shadow-sm" data-church-card="{{ $church->slug }}">
                        <div class="flex items-center gap-4">
                            <img src="{{ $church->logoUrl() }}" alt="{{ $church->name }} logo" width="56" height="56" loading="lazy" decoding="async" class="h-14 w-14 shrink-0 rounded-full bg-background object-cover">
                            <div class="min-w-0">
                                @if ($church->is_main)
                                    <p class="text-xs font-semibold uppercase tracking-wide text-primary-dark dark:text-primary">Main church</p>
                                @endif
                                <h2 class="text-lg font-bold text-text">
                                    <a href="{{ route('churches.show', $church) }}" class="hover:underline focus-visible:underline">{{ $church->name }}</a>
                                </h2>
                            </div>
                        </div>
                        @if (filled($church->address))
                            <p class="mt-4 text-sm text-body">{{ $church->address }}</p>
                        @endif
                        <div class="mt-auto flex flex-wrap gap-2 pt-5">
                            <x-site.button :href="route('churches.show', $church)">See {{ $church->name }}</x-site.button>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif

        <p class="mt-12 text-base text-body">
            Want to serve? <a href="{{ route('serve') }}" class="font-semibold text-primary-dark underline underline-offset-2 dark:text-primary">See the ways to serve</a>
            or <a href="{{ route('join.create') }}" class="font-semibold text-primary-dark underline underline-offset-2 dark:text-primary">apply to join</a>. No experience needed.
        </p>
    </section>
</x-public-layout>
