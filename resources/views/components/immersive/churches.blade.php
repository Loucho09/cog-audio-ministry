{{-- Churches: four beacons with rings of sound (scene shape 7). Read from the branches table, main church first.
     Missing addresses show a clear "to be added" note, never a guess. --}}
@props(['n' => '06', 'churches' => collect()])

@php
    $count = $churches->count();
    $words = [1 => 'One', 2 => 'Two', 3 => 'Three', 4 => 'Four', 5 => 'Five', 6 => 'Six', 7 => 'Seven', 8 => 'Eight', 9 => 'Nine', 10 => 'Ten'];
    $title = ($words[$count] ?? (string) $count).' '.\Illuminate\Support\Str::plural('church', $count).'. One team.';
    $master = $churches->first(fn ($church) => $church->is_main);
    $ordered = $master ? collect([$master])->merge($churches->reject(fn ($church) => $church->is($master)))->values() : $churches->values();
@endphp

<x-immersive.chapter id="churches" name="Churches" shape="7" labelledby="churches-title">
    <span class="imm-k imm-mono">{{ $n }} &middot; Our churches</span>
    <h2 id="churches-title">{{ $count > 0 ? $title : 'Our churches.' }}</h2>

    @if ($count > 0)
        <ul class="imm-churches">
            @foreach ($ordered as $church)
                @php($isMain = $master && $church->is($master))
                <li @class(['imm-main-church' => $isMain])>
                    <span class="imm-mono">Strip {{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}{{ $isMain ? ' · Main church' : '' }}</span>
                    <h3>{{ $church->name }}</h3>
                    @if (filled($church->address))
                        <p>{{ $church->address }}</p>
                    @else
                        {{-- TODO: add the address in Filament (Branches). --}}
                        <p class="imm-todo">Address to be added.</p>
                    @endif
                    @if ($church->safeFacebookUrl())
                        <a href="{{ $church->safeFacebookUrl() }}" target="_blank" rel="noopener noreferrer" aria-label="{{ $church->name }} on Facebook (opens in a new tab)">Facebook &rarr;</a>
                    @endif
                </li>
            @endforeach
        </ul>
    @else
        <p class="imm-todo">Churches will be listed soon.</p>
    @endif
</x-immersive.chapter>
