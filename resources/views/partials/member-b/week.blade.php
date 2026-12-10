{{-- "This week": the member's duties in the next 7 days with an outline status word. $home->week, $width, $motion. --}}
<section {{ $motion }} aria-labelledby="week-heading" class="ov-card {{ $width }}">
    <div class="ov-card-head">
        <h2 id="week-heading" class="ov-title">{{ __('terms.home.this_week') }}</h2>
        <a href="#duties-heading" class="ov-link">{{ __('terms.home.see_all') }}</a>
    </div>

    @if ($home->week->isEmpty())
        <p class="ov-empty">{{ __('terms.home.nothing_week') }}</p>
    @else
        <ul class="ov-rows ov-rows-lined mh-rows">
            @foreach ($home->week as $row)
                @php
                    [$look, $icon] = match ($row['tone']) {
                        'cover' => ['ov-status-need', 'heroicon-o-arrows-right-left'],
                        'confirmed' => ['ov-status-yes', 'heroicon-o-check'],
                        'covered' => ['', 'heroicon-o-check'],
                        default => ['ov-status-need', 'heroicon-o-clock'],
                    };
                @endphp
                <li data-week-row class="ov-row">
                    <p class="mh-date"><span>{{ $row['day'] }}</span> <b>{{ $row['number'] }}</b></p>
                    <div class="ov-row-text">
                        <p class="ov-row-title">{{ $row['title'] }}</p>
                        <p class="ov-row-hint">{{ $row['when'] }} · {{ $row['role'] }}</p>
                    </div>
                    <span class="ov-status {{ $look }}">{{ svg($icon, '', ['aria-hidden' => 'true']) }}{{ $row['pill'] }}</span>
                </li>
            @endforeach
        </ul>
    @endif
</section>
