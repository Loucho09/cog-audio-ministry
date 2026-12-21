{{-- One simple line drawing per orientation part ($key = section key). Decorative; the caption says what it shows.
     Strokes use currentColor: text-muted for outlines, text-primary for the part that matters. --}}
<figure class="rounded-console border border-border bg-background p-3" data-orientation-art="{{ $key }}">
    <svg viewBox="0 0 240 96" class="h-auto w-full text-muted" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
        @switch($key)
            @case('intro')
                {{-- speaker, sound waves, listeners --}}
                <rect x="16" y="24" width="36" height="52" rx="4" />
                <circle cx="34" cy="58" r="10" />
                <circle cx="34" cy="36" r="4" />
                <g class="text-primary">
                    <path d="M66 36a22 22 0 0 1 0 28" />
                    <path d="M80 28a34 34 0 0 1 0 44" />
                    <path d="M94 20a46 46 0 0 1 0 60" />
                </g>
                @foreach ([150, 180, 210] as $x)
                    <circle cx="{{ $x }}" cy="44" r="8" />
                    <path d="M{{ $x - 13 }} 76a13 13 0 0 1 26 0" />
                @endforeach
                @break
            @case('equipment')
                {{-- mic -> cable -> mixer -> speaker --}}
                <rect x="14" y="28" width="16" height="26" rx="8" />
                <path d="M22 54v14M14 68h16" />
                <path class="text-primary" d="M30 44c18 0 18 20 36 20h14" />
                <path class="text-primary" d="M76 60l6 4l-6 4" />
                <rect x="86" y="34" width="64" height="40" rx="4" />
                @foreach ([98, 112, 126, 140] as $i => $x)
                    <path d="M{{ $x }} 42v24" />
                    <rect x="{{ $x - 4 }}" y="{{ [52, 46, 56, 48][$i] }}" width="8" height="6" rx="1" class="text-primary" />
                @endforeach
                <path class="text-primary" d="M150 54h26" />
                <path class="text-primary" d="M172 50l6 4l-6 4" />
                <rect x="184" y="24" width="38" height="56" rx="4" />
                <circle cx="203" cy="60" r="11" />
                <circle cx="203" cy="36" r="4" />
                @break
            @case('audio-basics')
                {{-- faders beside a level meter --}}
                <rect x="20" y="12" width="128" height="72" rx="4" />
                @foreach ([40, 66, 92, 118] as $i => $x)
                    <path d="M{{ $x }} 22v52" />
                    <rect x="{{ $x - 7 }}" y="{{ [40, 30, 50, 44][$i] }}" width="14" height="8" rx="2" class="text-primary" />
                @endforeach
                @foreach (range(0, 7) as $i)
                    <rect x="170" y="{{ 74 - $i * 8 }}" width="40" height="5" rx="1" @class(['text-primary' => $i < 5]) />
                @endforeach
                @break
            @case('safety')
                {{-- warning sign, cable taped flat on the floor --}}
                <path class="text-primary" d="M48 14l30 52h-60z" />
                <path class="text-primary" d="M48 34v14M48 56v1" />
                <path d="M8 82h224" />
                <path class="text-primary" d="M96 76c30 0 40-4 70-4s40 4 66 4" />
                @foreach ([110, 150, 194] as $x)
                    <rect x="{{ $x }}" y="68" width="14" height="12" rx="1" />
                @endforeach
                @break
            @case('platform')
                {{-- phone with the member home --}}
                <rect x="90" y="6" width="60" height="86" rx="8" />
                <path d="M112 14h16" />
                <rect x="98" y="24" width="44" height="16" rx="2" class="text-primary" />
                <rect x="98" y="46" width="44" height="12" rx="2" />
                <rect x="98" y="64" width="44" height="12" rx="2" />
                @break
            @default
                {{-- checklist --}}
                <rect x="60" y="8" width="120" height="80" rx="4" />
                @foreach ([26, 48, 70] as $y)
                    <rect x="74" y="{{ $y - 7 }}" width="14" height="14" rx="2" />
                    <path class="text-primary" d="M77 {{ $y }}l3 3l6-6" />
                    <path d="M98 {{ $y }}h68" />
                @endforeach
        @endswitch
    </svg>
    <figcaption class="t-label mt-2 text-muted">{{ __('training.orientation.art.'.$key) }}</figcaption>
</figure>
