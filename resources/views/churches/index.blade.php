{{-- Public list of the churches the ministry serves (ChurchController@index), one panel per branch, each linking to its page. --}}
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
    <div class="imm imm-page">
        <x-immersive.page-head
            :kicker="config('ministry.name')"
            title="Our churches"
            lead="The COG Audio Ministry serves the sound, stage, and livestream at these Church of God churches in Cavite. One team, serving together."
        />

        @if ($churches->isEmpty())
            <p class="imm-church-after">Churches will be listed soon.</p>
        @else
            {{-- Main church first (controller order); its panel spans the row. The whole panel is the link. --}}
            <ul class="imm-churches" role="list" data-imm-enter>
                @foreach ($churches as $church)
                    <li @class(['imm-churches-main' => $church->is_main])>
                        <a class="imm-church" href="{{ route('churches.show', $church) }}" data-church-card="{{ $church->slug }}" @if ($church->is_main) data-main-church @endif>
                            <img src="{{ $church->logoUrl() }}" alt="" width="96" height="96" loading="lazy" decoding="async">
                            <div>
                                @if ($church->is_main)
                                    <span class="imm-k imm-mono">Main church</span>
                                @endif
                                <h2>{{ $church->name }}</h2>
                                @if (filled($church->address))
                                    <p>{{ $church->address }}</p>
                                @endif
                            </div>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif

        <p class="imm-church-after imm-church-text" data-imm-enter>
            Want to serve? <a href="{{ route('serve') }}">See the ways to serve</a>
            or <a href="{{ route('join.create') }}">apply to join</a>. No experience needed.
        </p>
    </div>
</x-public-layout>
