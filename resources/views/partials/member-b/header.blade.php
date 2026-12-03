{{-- Member home header: initial avatar, "Hi, [Name]", and the one notification bell on this page. --}}
<header class="relative z-30 flex items-center justify-between gap-3">
    <div class="flex min-w-0 items-center gap-3">
        <div aria-hidden="true" class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-primary/10 text-base font-bold text-primary-dark dark:text-primary">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</div>
        <div class="min-w-0 leading-tight">
            <p class="text-[0.8125rem] text-body">{{ __('terms.home.hi') }}</p>
            <p class="truncate text-lg font-bold text-text">{{ auth()->user()->name }}</p>
        </div>
    </div>
    <x-notification-bell />
</header>
