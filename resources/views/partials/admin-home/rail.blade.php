{{-- Admin icon rail, tablet only (md to xl), as in tablet-834.png: 96px white strip, "COG" on top, then Overview (active), Board, Members, News, More.
     Hidden on phone (bottom-menu.blade.php) and PC (sidebar.blade.php). Uses $branch, $links, $homeUrl, $inPanel. --}}
@php
    $item = 'flex h-[3.875rem] w-[4.75rem] flex-col items-center justify-center gap-1 rounded-console text-[0.6875rem] text-body hover:bg-text/5 hover:text-text focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-dark';
    $icon = 'h-5 w-5';
    $height = ($inPanel ?? false) ? 'md:sticky md:top-0 md:h-screen' : 'md:sticky md:top-16 md:h-[calc(100vh-4rem)]';
@endphp
<nav aria-label="{{ __('terms.admin_home.side_nav') }}" data-admin-rail class="hidden {{ $height }} md:flex md:w-24 md:shrink-0 md:flex-col md:items-center md:gap-1.5 md:border-r md:border-border md:bg-surface md:py-5 xl:hidden dark:md:border-control">
    <span class="mb-4 text-sm font-extrabold text-text">COG</span>
    <a href="{{ $homeUrl($branch?->id) }}" aria-current="page" class="{{ $item }} bg-primary/10 font-semibold text-primary-dark hover:bg-primary/10 hover:text-primary-dark dark:text-primary dark:hover:text-primary">
        @include('partials.admin-home.icon', ['name' => 'overview', 'class' => $icon])
        <span>{{ __('terms.admin_home.overview') }}</span>
    </a>
    <a href="{{ $links['board'] }}" class="{{ $item }}">
        @include('partials.admin-home.icon', ['name' => 'board', 'class' => $icon])
        <span>{{ __('terms.admin_home.board') }}</span>
    </a>
    <a href="{{ $links['members'] }}" class="{{ $item }}">
        @include('partials.admin-home.icon', ['name' => 'members', 'class' => $icon])
        <span>{{ __('terms.admin_home.members') }}</span>
    </a>
    <a href="{{ $links['announcements'] }}" class="{{ $item }}">
        @include('partials.admin-home.icon', ['name' => 'news', 'class' => $icon])
        <span>{{ __('terms.admin_home.news') }}</span>
    </a>
    @include('partials.admin-home.more', ['variant' => 'rail'])
</nav>
