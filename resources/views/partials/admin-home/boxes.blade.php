{{-- The four number boxes CH 01–04 (design lock): 2 x 2 on phone, 4 in a row from md. Short labels below xl, full labels on PC.
     CH 02 (empty spots) is the dark orange-red when above 0; the other numbers are `text`. $counts = OverviewCounts, $links. --}}
@php
    $box = 'flex flex-col gap-0.5 rounded-console border border-border bg-surface p-3 text-text hover:border-control focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-dark md:gap-1 md:p-3.5 xl:gap-1.5 xl:p-4 dark:border-control';
    $label = 'font-mono text-[0.6875rem] tracking-[0.06em] text-body';
    $num = 'font-mono text-2xl font-semibold leading-tight md:text-[1.625rem] xl:text-3xl';
    $hint = 'text-xs text-body xl:text-[0.8125rem]';
    $blue = 'text-xs text-primary-dark xl:text-[0.8125rem] dark:text-primary';
@endphp
<section aria-label="{{ __('terms.admin_home.channels') }}" data-boxes class="grid grid-cols-2 gap-2.5 md:grid-cols-4 xl:gap-3">
    <a href="{{ $links['applications'] }}" class="{{ $box }}">
        <span class="{{ $label }} xl:hidden">{{ __('terms.admin_home.ch1_short') }}</span>
        <span class="hidden {{ $label }} xl:block">{{ __('terms.admin_home.ch1') }}</span>
        <span class="{{ $num }}">{{ $counts->applications }}</span>
        <span class="{{ $blue }} xl:hidden">{{ __('terms.admin_home.ch1_short_hint') }}</span>
        <span class="hidden {{ $blue }} xl:block">{{ __('terms.admin_home.ch1_hint') }}</span>
    </a>
    <a href="{{ $links['board'] }}" class="{{ $box }}">
        <span class="{{ $label }} xl:hidden">{{ __('terms.admin_home.ch2_short') }}</span>
        <span class="hidden {{ $label }} xl:block">{{ __('terms.admin_home.ch2') }}</span>
        <span class="{{ $num }} {{ $counts->emptySpots > 0 ? 'text-warn' : '' }}" data-empty-spots="{{ $counts->emptySpots }}">{{ $counts->emptySpots }}</span>
        <span class="{{ $hint }}">{{ __('terms.admin_home.ch2_hint') }}</span>
    </a>
    <a href="{{ $links['swaps'] }}" class="{{ $box }}">
        <span class="{{ $label }} xl:hidden">{{ __('terms.admin_home.ch3_short') }}</span>
        <span class="hidden {{ $label }} xl:block">{{ __('terms.admin_home.ch3') }}</span>
        <span class="{{ $num }}">{{ $counts->covers }}</span>
        <span class="{{ $hint }} xl:hidden">{{ __('terms.admin_home.ch3_short_hint') }}</span>
        <span class="hidden {{ $hint }} xl:block">{{ __('terms.admin_home.ch3_hint') }}</span>
    </a>
    <a href="{{ $links['gear'] }}" class="{{ $box }}">
        <span class="{{ $label }} xl:hidden">{{ __('terms.admin_home.ch4_short') }}</span>
        <span class="hidden {{ $label }} xl:block">{{ __('terms.admin_home.ch4') }}</span>
        <span class="{{ $num }}">{{ $counts->gearOut }}</span>
        <span class="{{ $hint }}" data-gear-overdue="{{ $counts->gearOverdue }}">{{ $counts->gearOverdue > 0 ? __('terms.admin_home.ch4_overdue', ['count' => $counts->gearOverdue]) : __('terms.admin_home.ch4_ok') }}</span>
    </a>
</section>
