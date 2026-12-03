{{-- Admin icon rail, tablet only (md to xl), as in tablet-834.png: 96px white strip, "COG" on top, then Overview, Board, Members, News, More.
     ("News" stays short: "Announcements" does not fit the 76px item at 11px.) Hidden on phone and PC. $nav = AdminHome::nav(). --}}
@php
    $item = 'flex h-[3.875rem] w-[4.75rem] flex-col items-center justify-center gap-1 rounded-console text-[0.6875rem] text-body hover:bg-text/5 hover:text-text focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-dark';
    $active = 'bg-primary/10 font-semibold text-primary-dark hover:bg-primary/10 hover:text-primary-dark dark:text-primary dark:hover:text-primary';
    $rail = [
        'overview' => ['overview', __('terms.admin_home.overview'), $nav['overviewUrl']],
        'board' => ['board', __('terms.admin_home.board'), $nav['links']['board']],
        'members' => ['members', __('terms.admin_home.members'), $nav['links']['members']],
        'announcements' => ['news', __('terms.admin_home.news'), $nav['links']['announcements']],
    ];
@endphp
<nav aria-label="{{ __('terms.admin_home.side_nav') }}" data-admin-rail class="hidden md:sticky md:top-0 md:flex md:h-screen md:w-24 md:shrink-0 md:flex-col md:items-center md:gap-1.5 md:border-r md:border-border md:bg-surface md:py-5 xl:hidden dark:md:border-control">
    <span class="mb-4 text-sm font-extrabold text-text">COG</span>
    @foreach ($rail as $key => [$icon, $label, $href])
        <a href="{{ $href }}" @if ($nav['current'] === $key) aria-current="page" @endif class="{{ $item }} {{ $nav['current'] === $key ? $active : '' }}">
            @include('partials.admin-home.icon', ['name' => $icon, 'class' => 'h-5 w-5'])
            <span>{{ $label }}</span>
        </a>
    @endforeach
    @include('partials.admin-home.more', ['variant' => 'rail'])
</nav>
