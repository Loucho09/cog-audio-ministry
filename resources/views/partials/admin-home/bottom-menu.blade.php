{{-- Phone bottom menu (below md): Overview, Board, raised round "+" (New announcement), Members, More. Fixed to the bottom; dashboard-admin.blade.php keeps bottom padding so it never covers content. Uses $branch, $links, and optional $current (overview | board, default overview) to mark the page you are on. --}}
@php
    $link = 'flex min-h-11 flex-col items-center justify-center gap-1 text-xs text-body focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-dark';
    $icon = 'h-[1.375rem] w-[1.375rem]';
    $current ??= 'overview';
    $on = 'font-semibold text-primary-dark dark:text-primary';
@endphp
<nav aria-label="{{ __('terms.admin_home.bottom_nav') }}" data-admin-bottom class="fixed inset-x-0 bottom-0 z-50 border-t border-border bg-surface pb-[env(safe-area-inset-bottom)] md:hidden">
    <ul class="grid h-[4.25rem] grid-cols-5 items-center">
        <li>
            <a href="{{ route('dashboard', array_filter(['branch' => $branch?->id])) }}" @if ($current === 'overview') aria-current="page" @endif class="{{ $link }} {{ $current === 'overview' ? $on : '' }}">
                <x-tabler-icon name="home" class="{{ $icon }}" />{{ __('terms.admin_home.overview') }}
            </a>
        </li>
        <li>
            <a href="{{ $links['board'] }}" @if ($current === 'board') aria-current="page" @endif class="{{ $link }} {{ $current === 'board' ? $on : '' }}">
                <x-tabler-icon name="calendar" class="{{ $icon }}" />{{ __('terms.admin_home.board') }}
            </a>
        </li>
        <li class="flex justify-center">
            <a href="{{ $links['announcement'] }}" aria-label="{{ __('terms.admin_home.new_announcement') }}" class="-mt-7 flex h-[3.75rem] w-[3.75rem] items-center justify-center rounded-full bg-button text-white ring-4 ring-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-dark">
                <x-tabler-icon name="plus" class="h-7 w-7" />
            </a>
        </li>
        <li>
            <a href="{{ $links['members'] }}" class="{{ $link }}">
                <x-tabler-icon name="users" class="{{ $icon }}" />{{ __('terms.admin_home.members') }}
            </a>
        </li>
        <li class="flex">
            @include('partials.admin-home.more', ['variant' => 'bottom'])
        </li>
    </ul>
</nav>
