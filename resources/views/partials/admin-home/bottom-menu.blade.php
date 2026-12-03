{{-- Phone bottom menu (below md), as in phone-390.png: Overview, Board, raised round "+" (New announcement), Members, More. 76px tall,
     fixed to the bottom; the page keeps bottom padding so it never covers content. Uses $branch, $links, $homeUrl, and optional
     $current (overview | board, default overview) to mark the page you are on. --}}
@php
    $link = 'flex min-h-11 flex-col items-center justify-center gap-1 text-[0.6875rem] text-body focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-dark';
    $current ??= 'overview';
    $on = 'font-semibold text-primary-dark dark:text-primary';
    $overviewUrl = isset($homeUrl) ? $homeUrl($branch?->id) : route('dashboard', array_filter(['branch' => $branch?->id]));
@endphp
<nav aria-label="{{ __('terms.admin_home.bottom_nav') }}" data-admin-bottom class="fixed inset-x-0 bottom-0 z-40 border-t border-border bg-surface pb-[env(safe-area-inset-bottom)] md:hidden dark:border-control">
    <ul class="grid h-[4.75rem] grid-cols-5 items-center">
        <li>
            <a href="{{ $overviewUrl }}" @if ($current === 'overview') aria-current="page" @endif class="{{ $link }} {{ $current === 'overview' ? $on : '' }}">
                @include('partials.admin-home.icon', ['name' => 'overview'])<span>{{ __('terms.admin_home.overview') }}</span>
            </a>
        </li>
        <li>
            <a href="{{ $links['board'] }}" @if ($current === 'board') aria-current="page" @endif class="{{ $link }} {{ $current === 'board' ? $on : '' }}">
                @include('partials.admin-home.icon', ['name' => 'board'])<span>{{ __('terms.admin_home.board') }}</span>
            </a>
        </li>
        <li class="flex justify-center">
            <a href="{{ $links['announcement'] }}" aria-label="{{ __('terms.admin_home.new_announcement') }}" class="-mt-7 flex h-[3.75rem] w-[3.75rem] items-center justify-center rounded-full bg-button text-white ring-4 ring-section focus-visible:outline-none focus-visible:ring-primary-dark dark:ring-background">
                @include('partials.admin-home.icon', ['name' => 'plus', 'class' => 'h-[1.625rem] w-[1.625rem]'])
            </a>
        </li>
        <li>
            <a href="{{ $links['members'] }}" class="{{ $link }}">
                @include('partials.admin-home.icon', ['name' => 'members'])<span>{{ __('terms.admin_home.members') }}</span>
            </a>
        </li>
        <li class="flex">
            @include('partials.admin-home.more', ['variant' => 'bottom'])
        </li>
    </ul>
</nav>
