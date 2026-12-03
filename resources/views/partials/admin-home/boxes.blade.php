{{-- The four number boxes. Overdue gear is emphasised in text weight, never red (red is for cover and live only). $counts = OverviewCounts, $links. Each box links to the page where the work is done. --}}
@php
    $box = 'flex min-h-11 flex-col gap-1.5 rounded-console border border-border bg-surface dark:border-control p-4 text-text hover:border-control focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-dark';
    $label = 'font-mono text-[0.6875rem] tracking-[0.06em] text-body';
    $num = 'font-mono text-3xl font-semibold leading-none';
    $hint = 'text-[0.8125rem] text-body';
@endphp
<section aria-label="{{ __('terms.admin_home.channels') }}" data-boxes class="grid grid-cols-2 gap-3 md:grid-cols-4">
    {{-- Short labels below lg (phone 2x2, tablet one row of 4); full labels on PC. --}}
    <a href="{{ $links['applications'] }}" class="{{ $box }}">
        <span class="hidden {{ $label }} lg:block">{{ __('terms.admin_home.ch1') }}</span>
        <span class="{{ $label }} lg:hidden">{{ __('terms.admin_home.ch1_short') }}</span>
        <span class="{{ $num }}">{{ $counts->applications }}</span>
        <span class="{{ $hint }} text-primary-dark lg:hidden dark:text-primary">{{ __('terms.admin_home.ch1_short_hint') }}</span>
        <span class="hidden {{ $hint }} text-primary-dark lg:block dark:text-primary">{{ __('terms.admin_home.ch1_hint') }}</span>
    </a>
    <a href="{{ $links['board'] }}" class="{{ $box }}">
        <span class="{{ $label }} lg:hidden">{{ __('terms.admin_home.ch2_short') }}</span>
        <span class="hidden {{ $label }} lg:block">{{ __('terms.admin_home.ch2') }}</span>
        <span class="{{ $num }}">{{ $counts->emptySpots }}</span>
        <span class="{{ $hint }}">{{ __('terms.admin_home.ch2_hint') }}</span>
    </a>
    <a href="{{ $links['swaps'] }}" class="{{ $box }}">
        <span class="{{ $label }} lg:hidden">{{ __('terms.admin_home.ch3_short') }}</span>
        <span class="hidden {{ $label }} lg:block">{{ __('terms.admin_home.ch3') }}</span>
        <span class="{{ $num }}">{{ $counts->covers }}</span>
        <span class="{{ $hint }} lg:hidden">{{ __('terms.admin_home.ch3_short_hint') }}</span>
        <span class="hidden {{ $hint }} lg:block">{{ __('terms.admin_home.ch3_hint') }}</span>
    </a>
    <a href="{{ $links['gear'] }}" class="{{ $box }}">
        <span class="{{ $label }} lg:hidden">{{ __('terms.admin_home.ch4_short') }}</span>
        <span class="hidden {{ $label }} lg:block">{{ __('terms.admin_home.ch4') }}</span>
        <span class="{{ $num }}">{{ $counts->gearOut }}</span>
        <span class="text-[0.8125rem] {{ $counts->gearOverdue > 0 ? 'font-semibold text-text' : 'text-body' }}" data-gear-overdue="{{ $counts->gearOverdue }}">{{ $counts->gearOverdue > 0 ? __('terms.admin_home.ch4_overdue', ['count' => $counts->gearOverdue]) : __('terms.admin_home.ch4_ok') }}</span>
    </a>
</section>
