{{-- The four number boxes (pick 10.3): blue ring icon, number, label, small line. The whole box is the link. 2 x 2 on phone, 4 in a row from 768px.
     $counts = OverviewCounts, $links. The number is real text for screen readers; the visible copy counts up once (resources/js/app-motion.js). --}}
@php
    $boxes = [
        ['applications', 'heroicon-o-inbox', $counts->applications, __('terms.admin_home.boxes.applications_hint')],
        ['spots', 'heroicon-o-calendar', $counts->emptySpots, __('terms.admin_home.boxes.spots_hint')],
        ['covers', 'heroicon-o-arrows-right-left', $counts->covers, __('terms.admin_home.boxes.covers_hint')],
        ['gear', 'heroicon-o-microphone', $counts->gearOut, $counts->gearOverdue > 0 ? __('terms.admin_home.boxes.gear_overdue', ['count' => $counts->gearOverdue]) : __('terms.admin_home.boxes.gear_ok')],
    ];
    $urls = ['applications' => $links['applications'], 'spots' => $links['board'], 'covers' => $links['swaps'], 'gear' => $links['gear']];
@endphp
<section aria-label="{{ __('terms.admin_home.boxes.label') }}" data-boxes class="ov-boxes">
    @foreach ($boxes as [$key, $icon, $number, $hint])
        <a href="{{ $urls[$key] }}" data-box="{{ $key }}" data-enter class="ov-box app-lift">
            @include('partials.admin-home.ring', ['name' => $icon])
            <span class="ov-box-text">
                <span class="ov-box-number" @if ($key === 'spots') data-empty-spots="{{ $number }}" @endif><span class="sr-only">{{ $number }}</span><span aria-hidden="true" data-count-up="{{ $number }}">{{ $number }}</span></span>
                <span class="ov-box-label">{{ __('terms.admin_home.boxes.'.$key) }}</span>
                <span class="ov-box-hint" @if ($key === 'gear') data-gear-overdue="{{ $counts->gearOverdue }}" @endif>{{ $hint }}</span>
            </span>
        </a>
    @endforeach
</section>
