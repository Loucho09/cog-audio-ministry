{{-- The member's numbers, like the admin number boxes: counts of data this page already has (no extra queries).
     The number is real text for screen readers; the visible copy counts up once (resources/js/app-motion.js). --}}
@php
    $monthEnd = now()->timezone(config('app.timezone'))->endOfMonth();
    $numbers = [
        ['duties', 'heroicon-o-calendar', __('terms.home.stat_duties'), $duties->filter(fn ($duty) => $duty->status !== \App\Enums\DutyStatus::Declined && $duty->event->starts_at->lte($monthEnd))->count()],
        ['cover', 'heroicon-o-arrows-right-left', __('terms.home.stat_cover'), $duties->where('status', \App\Enums\DutyStatus::SwapRequested)->count()],
        ['gear', 'heroicon-o-microphone', __('terms.home.stat_gear'), $home->borrowed->count()],
    ];
@endphp
<section aria-label="{{ __('terms.home.stats') }}" data-enter class="ov-boxes mh-boxes">
    @foreach ($numbers as [$key, $icon, $label, $number])
        <div data-stat="{{ $key }}" class="ov-box">
            @include('partials.admin-home.ring', ['name' => $icon])
            <p class="ov-box-text">
                <span class="ov-box-number"><span class="sr-only">{{ $number }}</span><span aria-hidden="true" data-count-up="{{ $number }}">{{ $number }}</span></span>
                <span class="ov-box-label">{{ $label }}</span>
            </p>
        </div>
    @endforeach
</section>
