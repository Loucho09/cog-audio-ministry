{{-- Admin icon rail, tablet only (md to lg). Five items: Overview (to-do badge), Board, Members, News, More. Same links as the PC sidebar. Hidden on phone (bottom-menu.blade.php) and PC (sidebar.blade.php). Uses $branch, $links, $inbox. --}}
@php
    $item = 'flex h-16 flex-col items-center justify-center gap-1 rounded-console px-1 text-xs font-medium text-body hover:bg-text/5 hover:text-text focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-dark';
    $active = 'bg-primary/10 font-semibold text-primary-dark dark:text-primary';
    $icon = 'h-[1.375rem] w-[1.375rem] shrink-0';
    $todoCount = $inbox->count();
@endphp
<nav aria-label="{{ __('terms.admin_home.side_nav') }}" data-admin-rail class="hidden md:sticky md:top-20 md:flex md:flex-col md:gap-1 md:self-start md:rounded-console md:border md:border-border md:bg-surface md:dark:border-control md:p-2 lg:hidden">
    <a href="{{ route('dashboard', array_filter(['branch' => $branch?->id])) }}" aria-current="page" class="{{ $item }} {{ $active }} relative">
        <x-tabler-icon name="home" class="{{ $icon }}" />
        <span>{{ __('terms.admin_home.overview') }}</span>
        @if ($todoCount > 0)
            <span class="absolute right-1.5 top-1.5 rounded-console bg-button px-1.5 font-mono text-[0.6875rem] font-semibold leading-5 text-white">{{ $todoCount }}</span>
        @endif
    </a>
    <a href="{{ $links['board'] }}" class="{{ $item }}">
        <x-tabler-icon name="calendar" class="{{ $icon }}" />
        <span>{{ __('terms.admin_home.board') }}</span>
    </a>
    <a href="{{ $links['members'] }}" class="{{ $item }}">
        <x-tabler-icon name="users" class="{{ $icon }}" />
        <span>{{ __('terms.admin_home.members') }}</span>
    </a>
    <a href="{{ $links['announcements'] }}" class="{{ $item }}">
        <x-tabler-icon name="broadcast" class="{{ $icon }}" />
        <span>{{ __('terms.admin_home.news') }}</span>
    </a>
    @include('partials.admin-home.more', ['variant' => 'rail'])
</nav>
