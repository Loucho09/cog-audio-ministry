{{-- The four number boxes. $counts = OverviewCounts, $links. Each box links to the page where the work is done. --}}
@php
    $box = 'flex min-h-11 flex-col gap-1.5 rounded-console border border-border bg-surface p-4 text-text hover:border-control focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-dark';
    $label = 'font-mono text-[0.6875rem] tracking-[0.06em] text-body';
    $num = 'font-mono text-3xl font-semibold leading-none';
    $hint = 'text-[0.8125rem] text-body';
@endphp
<section aria-label="{{ __('terms.admin_home.channels') }}" data-boxes class="grid grid-cols-2 gap-3 lg:grid-cols-4">
    <a href="{{ $links['applications'] }}" class="{{ $box }}">
        <span class="{{ $label }}">{{ __('terms.admin_home.ch1') }}</span>
        <span class="{{ $num }}">{{ $counts->applications }}</span>
        <span class="{{ $hint }} text-primary-dark dark:text-primary">{{ __('terms.admin_home.ch1_hint') }}</span>
    </a>
    <a href="{{ $links['board'] }}" class="{{ $box }}">
        <span class="{{ $label }}">{{ __('terms.admin_home.ch2') }}</span>
        <span class="{{ $num }}">{{ $counts->emptySpots }}</span>
        <span class="{{ $hint }}">{{ __('terms.admin_home.ch2_hint') }}</span>
    </a>
    <a href="{{ $links['swaps'] }}" class="{{ $box }}">
        <span class="{{ $label }}">{{ __('terms.admin_home.ch3') }}</span>
        <span class="{{ $num }}">{{ $counts->covers }}</span>
        <span class="{{ $hint }}">{{ __('terms.admin_home.ch3_hint') }}</span>
    </a>
    <a href="{{ $links['gear'] }}" class="{{ $box }}">
        <span class="{{ $label }}">{{ __('terms.admin_home.ch4') }}</span>
        <span class="{{ $num }}">{{ $counts->gearOut }}</span>
        <span class="{{ $hint }} {{ $counts->gearOverdue > 0 ? 'font-semibold text-live' : '' }}">{{ $counts->gearOverdue > 0 ? __('terms.admin_home.ch4_overdue', ['count' => $counts->gearOverdue]) : __('terms.admin_home.ch4_ok') }}</span>
    </a>
</section>
