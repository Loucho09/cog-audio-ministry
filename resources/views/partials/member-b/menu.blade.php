{{-- Phone bottom menu (below md): Home, Schedule, raised round Scan gear, Covers, Me. --}}
@php
    $link = 'flex min-h-11 flex-col items-center justify-center gap-1 text-xs focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-dark';
@endphp
<nav aria-label="{{ __('terms.home.menu') }}" class="fixed inset-x-0 bottom-0 z-40 border-t border-border bg-surface pb-[env(safe-area-inset-bottom)] md:hidden">
    <ul class="grid h-[4.25rem] grid-cols-5 items-center">
        <li>
            <a href="{{ route('dashboard') }}" aria-current="page" class="{{ $link }} font-semibold text-primary-dark dark:text-primary">
                <x-tabler-icon name="home" class="h-[1.375rem] w-[1.375rem]" />{{ __('terms.home.home') }}
            </a>
        </li>
        <li>
            <a href="#duties-heading" class="{{ $link }} text-body">
                <x-tabler-icon name="calendar" class="h-[1.375rem] w-[1.375rem]" />{{ __('terms.home.schedule') }}
            </a>
        </li>
        <li class="flex justify-center">
            <a href="{{ route('equipment.scanner') }}" aria-label="{{ __('terms.things.scan_gear') }}" class="-mt-7 flex h-[3.75rem] w-[3.75rem] items-center justify-center rounded-full bg-console text-white ring-4 ring-background dark:border dark:border-text/40 dark:bg-border focus-visible:outline-none focus-visible:ring-primary-dark">
                <x-tabler-icon name="qrcode" class="h-[1.625rem] w-[1.625rem]" />
            </a>
        </li>
        <li>
            <a href="#covers" class="{{ $link }} text-body">
                <x-tabler-icon name="arrows-exchange" class="h-[1.375rem] w-[1.375rem]" />{{ __('terms.home.covers') }}
            </a>
        </li>
        <li>
            <a href="{{ route('profile.edit') }}" class="{{ $link }} text-body">
                <x-tabler-icon name="user" class="h-[1.375rem] w-[1.375rem]" />{{ __('terms.home.me') }}
            </a>
        </li>
    </ul>
</nav>
