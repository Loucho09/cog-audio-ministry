{{-- The four number boxes CH 01–04 (design lock): 2 x 2 on phone, 4 in a row from md. Short labels below xl, full labels on PC.
     CH 02 (empty spots) is the dark orange-red when above 0; the other numbers are `text`. $counts = OverviewCounts, $links.
     V14 (S6b): stat-tile look (x-stat-tile: 16px card, soft shadow, big mono number), whole tile is the link (hover lift on
     desktop). The number is real text for screen readers; the visible copy counts up once (resources/js/app-motion.js). --}}
@php
    $box = 'app-lift flex flex-col gap-1 rounded-card border border-border bg-surface p-4 text-text shadow-card hover:border-control focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-dark sm:p-5 xl:gap-1.5 xl:p-6';
    $label = 'font-mono text-[0.6875rem] font-medium uppercase tracking-[0.08em] text-muted';
    $num = 'mt-1 font-mono text-[2rem] font-semibold leading-none tracking-tight tabular-nums md:text-4xl xl:text-5xl';
    $hint = 'mt-1 text-xs text-body xl:text-[0.8125rem]';
    $blue = 'mt-1 text-xs text-primary-dark xl:text-[0.8125rem] dark:text-primary';
    $figure = fn ($n) => '<span class="sr-only">'.(int) $n.'</span><span aria-hidden="true" data-count-up="'.(int) $n.'">'.(int) $n.'</span>';
@endphp
<section aria-label="{{ __('terms.admin_home.channels') }}" data-boxes class="grid grid-cols-2 gap-3 md:grid-cols-4 md:gap-4 xl:gap-6">
    <a href="{{ $links['applications'] }}" data-enter class="{{ $box }}">
        <span class="{{ $label }} xl:hidden">{{ __('terms.admin_home.ch1_short') }}</span>
        <span class="hidden {{ $label }} xl:block">{{ __('terms.admin_home.ch1') }}</span>
        <span class="{{ $num }}">{!! $figure($counts->applications) !!}</span>
        <span class="{{ $blue }} xl:hidden">{{ __('terms.admin_home.ch1_short_hint') }}</span>
        <span class="hidden {{ $blue }} xl:block">{{ __('terms.admin_home.ch1_hint') }}</span>
    </a>
    <a href="{{ $links['board'] }}" data-enter class="{{ $box }}">
        <span class="{{ $label }} xl:hidden">{{ __('terms.admin_home.ch2_short') }}</span>
        <span class="hidden {{ $label }} xl:block">{{ __('terms.admin_home.ch2') }}</span>
        <span class="{{ $num }} {{ $counts->emptySpots > 0 ? 'text-warn' : '' }}" data-empty-spots="{{ $counts->emptySpots }}">{!! $figure($counts->emptySpots) !!}</span>
        <span class="{{ $hint }}">{{ __('terms.admin_home.ch2_hint') }}</span>
    </a>
    <a href="{{ $links['swaps'] }}" data-enter class="{{ $box }}">
        <span class="{{ $label }} xl:hidden">{{ __('terms.admin_home.ch3_short') }}</span>
        <span class="hidden {{ $label }} xl:block">{{ __('terms.admin_home.ch3') }}</span>
        <span class="{{ $num }}">{!! $figure($counts->covers) !!}</span>
        <span class="{{ $hint }} xl:hidden">{{ __('terms.admin_home.ch3_short_hint') }}</span>
        <span class="hidden {{ $hint }} xl:block">{{ __('terms.admin_home.ch3_hint') }}</span>
    </a>
    <a href="{{ $links['gear'] }}" data-enter class="{{ $box }}">
        <span class="{{ $label }} xl:hidden">{{ __('terms.admin_home.ch4_short') }}</span>
        <span class="hidden {{ $label }} xl:block">{{ __('terms.admin_home.ch4') }}</span>
        <span class="{{ $num }}">{!! $figure($counts->gearOut) !!}</span>
        <span class="{{ $hint }}" data-gear-overdue="{{ $counts->gearOverdue }}">{{ $counts->gearOverdue > 0 ? __('terms.admin_home.ch4_overdue', ['count' => $counts->gearOverdue]) : __('terms.admin_home.ch4_ok') }}</span>
    </a>
</section>
