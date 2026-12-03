{{-- Member side navigation. Tablet (md to lg): slim icon rail with short labels. PC (lg+): full sidebar with words. Hidden on phone (phone uses menu.blade.php). Sticky below the top navbar (h-16). Section links point to anchors on this page. --}}
@php
    $item = 'flex min-h-11 items-center gap-3 rounded-console px-3 text-sm font-medium text-body hover:bg-text/5 hover:text-text focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-dark md:h-16 md:flex-col md:justify-center md:gap-1 md:px-1 md:text-xs lg:h-11 lg:flex-row lg:justify-start lg:gap-3 lg:px-3 lg:text-[0.9375rem]';
    $active = 'bg-primary/10 font-semibold text-primary-dark dark:text-primary';
    $icon = 'h-[1.375rem] w-[1.375rem] shrink-0';
@endphp
<nav aria-label="{{ __('terms.home.sidebar') }}" class="hidden md:sticky md:top-20 md:flex md:flex-col md:gap-1 md:self-start md:rounded-console md:border md:border-border md:bg-surface md:p-2 lg:p-4">
    <div class="hidden px-3 pb-4 pt-1 lg:block">
        <p class="text-base font-bold leading-tight text-text">{{ config('ministry.name') }}</p>
        <p class="mt-0.5 font-mono text-[0.6875rem] uppercase tracking-[0.06em] text-body">{{ config('ministry.subheader') }}</p>
    </div>

    <a href="{{ route('dashboard') }}" aria-current="page" class="{{ $item }} {{ $active }}">
        <x-tabler-icon name="home" class="{{ $icon }}" />
        <span>{{ __('terms.home.home') }}</span>
    </a>
    <a href="#duties-heading" class="{{ $item }}">
        <x-tabler-icon name="calendar" class="{{ $icon }}" />
        <span class="lg:hidden">{{ __('terms.home.schedule') }}</span>
        <span class="hidden lg:inline">{{ __('terms.home.my_schedule') }}</span>
    </a>
    <a href="#covers" class="{{ $item }}">
        <x-tabler-icon name="arrows-exchange" class="{{ $icon }}" />
        <span>{{ __('terms.home.covers') }}</span>
    </a>
    <a href="#availability" class="{{ $item }} hidden lg:flex">
        <x-tabler-icon name="clock" class="{{ $icon }}" />
        <span>{{ __('terms.home.days_off') }}</span>
    </a>
    <a href="#training" class="{{ $item }} hidden lg:flex">
        <x-tabler-icon name="headphones" class="{{ $icon }}" />
        <span>{{ __('terms.home.my_training') }}</span>
    </a>
    <a href="{{ route('profile.edit') }}" class="{{ $item }}">
        <x-tabler-icon name="user" class="{{ $icon }}" />
        <span class="lg:hidden">{{ __('terms.home.me') }}</span>
        <span class="hidden lg:inline">{{ __('terms.home.my_profile') }}</span>
    </a>
    <a href="{{ route('settings.edit') }}" data-settings-link class="{{ $item }}">
        <x-tabler-icon name="adjustments-horizontal" class="{{ $icon }}" />
        <span>{{ __('settings.link') }}</span>
    </a>

    <a href="{{ route('equipment.scanner') }}" aria-label="{{ __('terms.things.scan_gear') }}" title="{{ __('terms.things.scan_gear') }}" class="mt-2 flex h-[3.75rem] w-[3.75rem] items-center justify-center self-center rounded-full bg-console text-white dark:border dark:border-text/40 dark:bg-border focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-dark md:mt-3 lg:mt-5 lg:h-12 lg:w-full lg:gap-2.5 lg:self-stretch lg:rounded-console lg:text-[0.9375rem] lg:font-semibold">
        <x-tabler-icon name="qrcode" class="h-[1.625rem] w-[1.625rem] shrink-0 lg:h-5 lg:w-5" />
        <span class="hidden lg:inline">{{ __('terms.things.scan_gear') }}</span>
    </a>
</nav>
