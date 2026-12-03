{{-- Member home header. Phone and tablet: initial avatar, "Hi, [Name]", bell. PC (lg+): "Hi, [Name]" on one line, the big heading, bell and avatar on the right. The h1 is screen-reader only below lg because the to-do card is a h2. --}}
@php
    $initial = mb_strtoupper(mb_substr(auth()->user()->name, 0, 1));
    $heading = $home->current === null ? __('terms.todo.all_set') : __('terms.home.count', ['count' => $home->actionCount]);
@endphp
<header class="relative z-30 flex items-center justify-between gap-3">
    <div class="flex min-w-0 items-center gap-3">
        <div aria-hidden="true" class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-primary/10 text-base font-bold text-primary-dark lg:hidden dark:text-primary">{{ $initial }}</div>
        <div class="min-w-0 leading-tight">
            <p class="text-[0.8125rem] text-body lg:inline lg:text-base">{{ __('terms.home.hi') }}</p>
            <p class="truncate text-lg font-bold text-text lg:inline lg:text-base lg:font-semibold">{{ auth()->user()->name }}</p>
            <h1 class="sr-only lg:not-sr-only lg:mt-1.5 lg:text-3xl lg:font-bold lg:tracking-[-0.01em] lg:text-text">{{ $heading }}</h1>
        </div>
    </div>
    <div class="flex shrink-0 items-center gap-3">
        <x-notification-bell />
        <a href="{{ route('profile.edit') }}" aria-label="{{ __('terms.home.my_profile') }}" class="hidden h-12 w-12 items-center justify-center rounded-full bg-primary/10 text-base font-bold text-primary-dark focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-dark lg:flex dark:text-primary">
            <span aria-hidden="true">{{ $initial }}</span>
        </a>
    </div>
</header>
