{{-- Churches: map of light + live preview (brain/Features/homepage-churches-map.md, reference docs/design/homepage-immersive/3d.html `.cmap`).
     Read from the branches table, main church first. Branch values reach the script only as escaped data-* attributes
     (resources/js/immersive/churches.js). A branch without coordinates gets a chip but no pin.
     Without JS the chips and the main church preview below are still complete. --}}
@props(['n' => '06', 'churches' => collect()])

@php
    $count = $churches->count();
    $words = [1 => 'One', 2 => 'Two', 3 => 'Three', 4 => 'Four', 5 => 'Five', 6 => 'Six', 7 => 'Seven', 8 => 'Eight', 9 => 'Nine', 10 => 'Ten'];
    $title = ($words[$count] ?? (string) $count).' '.\Illuminate\Support\Str::plural('church', $count).'. One team.';
    $master = $churches->first(fn ($church) => $church->is_main);
    $ordered = $master ? collect([$master])->merge($churches->reject(fn ($church) => $church->is($master)))->values() : $churches->values();
    $pinned = $ordered->filter(fn ($church) => $church->hasCoordinates())->count();
    $first = $ordered->first();
    $embed = fn ($church) => 'https://maps.google.com/maps?q='.$church->latitude.','.$church->longitude.'&z=16&t=m&output=embed';
    $directions = fn ($church) => $church->safeMapUrl()
        ?? ($church->hasCoordinates() ? 'https://www.google.com/maps/search/?api=1&query='.$church->latitude.','.$church->longitude : null);
@endphp

<x-immersive.chapter id="churches" name="Churches" shape="7" labelledby="churches-title">
    <span class="imm-k imm-mono">{{ $n }} &middot; Our churches</span>
    <h2 id="churches-title">{{ $count > 0 ? $title : 'Our churches.' }}</h2>

    @if ($count > 0)
        <div class="imm-cmap" data-churches>
            {{-- Announces the chosen church; the preview itself (with the iframe) is not a live region. --}}
            <p class="sr-only" data-churches-status aria-live="polite" aria-atomic="true"></p>
            <div>
                @if ($pinned > 0)
                    <div class="imm-lmap">
                        <canvas data-churches-map role="img" aria-label="Map showing where our churches are. Use the buttons below to choose a church."></canvas>
                        <span class="imm-attr">&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a> contributors</span>
                    </div>
                @endif
                <div class="imm-cchips" data-churches-chips role="group" aria-label="Choose a church">
                    @foreach ($ordered as $church)
                        @php($isMain = $master && $church->is($master))
                        <button
                            type="button"
                            aria-pressed="{{ $loop->first ? 'true' : 'false' }}"
                            aria-controls="churches-preview"
                            data-church
                            data-name="{{ $church->name }}"
                            data-tag="{{ $isMain ? 'Main church' : 'Church' }}"
                            data-addr="{{ $church->address }}"
                            @if ($church->hasCoordinates()) data-lat="{{ $church->latitude }}" data-lng="{{ $church->longitude }}" @endif
                            @if ($directions($church)) data-url="{{ $directions($church) }}" @endif
                            data-img="{{ $church->logoUrl() }}"
                            @if ($church->logoCrop()) data-crop="{{ $church->logoCrop() }}" @endif
                            @if ($isMain) data-main @endif
                        ><img src="{{ $church->logoUrl() }}" alt="" width="34" height="34" loading="lazy" decoding="async">{{ $church->name }}</button>
                    @endforeach
                </div>
            </div>

            {{-- Preview of the selected church (server-rendered for the first one; the script swaps it). --}}
            <div class="imm-cpv" id="churches-preview" data-churches-preview>
                <div class="imm-gmap">
                    @if ($first->hasCoordinates())
                        <iframe title="Google map of {{ $first->name }}" loading="lazy" referrerpolicy="no-referrer-when-downgrade" src="{{ $embed($first) }}"></iframe>
                    @else
                        <p class="imm-todo">Map location to be added.</p>
                    @endif
                </div>
                <div @class(['imm-cbox', 'imm-cbox-main' => $master && $first->is($master)])>
                    <div class="imm-pvh">
                        <img src="{{ $first->logoUrl() }}" alt="{{ $first->name }} logo" width="96" height="96" loading="lazy" decoding="async">
                        <div>
                            <span class="imm-mono">{{ $master && $first->is($master) ? 'Main church' : 'Church' }}</span>
                            <b>{{ $first->name }}</b>
                            @if (filled($first->address))
                                <p>{{ $first->address }}</p>
                            @else
                                {{-- TODO: add the address in Filament (Branches). --}}
                                <p class="imm-todo">Address to be added.</p>
                            @endif
                        </div>
                    </div>
                    @if ($directions($first))
                        <a class="imm-dir" href="{{ $directions($first) }}" target="_blank" rel="noopener" aria-label="Get directions to {{ $first->name }} (opens in a new tab)">Get directions &rarr;</a>
                    @endif
                </div>
            </div>
        </div>

        {{-- A plain link to each church's own page (also how Google finds them from the homepage). --}}
        <nav class="imm-clinks" aria-label="Church pages">
            @foreach ($ordered as $church)
                <a href="{{ route('churches.show', $church) }}">{{ $church->name }} <span aria-hidden="true">&rarr;</span></a>
            @endforeach
        </nav>
    @else
        <p class="imm-todo">Churches will be listed soon.</p>
    @endif
</x-immersive.chapter>
