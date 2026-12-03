{{-- Phone bottom menu (below md), as in phone-390.png: Overview, Board, raised round "+" (New announcement), Members, More. 76px tall,
     fixed to the bottom; the page keeps bottom padding so it never covers content. $nav = AdminHome::nav() (marks the current page). --}}
@php
    $link = 'flex min-h-11 flex-col items-center justify-center gap-1 text-[0.6875rem] text-body focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-dark';
    $on = 'font-semibold text-primary-dark dark:text-primary';
    $tabs = [
        'overview' => ['overview', __('terms.admin_home.overview'), $nav['overviewUrl']],
        'board' => ['board', __('terms.admin_home.board'), $nav['links']['board']],
    ];
@endphp
<nav aria-label="{{ __('terms.admin_home.bottom_nav') }}" data-admin-bottom class="fixed inset-x-0 bottom-0 z-40 border-t border-border bg-surface pb-[env(safe-area-inset-bottom)] md:hidden dark:border-control">
    <ul class="grid h-[4.75rem] grid-cols-5 items-center">
        @foreach ($tabs as $key => [$icon, $label, $href])
            <li>
                <a href="{{ $href }}" @if ($nav['current'] === $key) aria-current="page" @endif class="{{ $link }} {{ $nav['current'] === $key ? $on : '' }}">
                    @include('partials.admin-home.icon', ['name' => $icon])<span>{{ $label }}</span>
                </a>
            </li>
        @endforeach
        <li class="flex justify-center">
            <a href="{{ $nav['links']['announcement'] }}" aria-label="{{ __('terms.admin_home.new_announcement') }}" class="-mt-7 flex h-[3.75rem] w-[3.75rem] items-center justify-center rounded-full bg-button text-white ring-4 ring-section focus-visible:outline-none focus-visible:ring-primary-dark dark:ring-background">
                @include('partials.admin-home.icon', ['name' => 'plus', 'class' => 'h-[1.625rem] w-[1.625rem]'])
            </a>
        </li>
        <li>
            <a href="{{ $nav['links']['members'] }}" @if ($nav['current'] === 'members') aria-current="page" @endif class="{{ $link }}">
                @include('partials.admin-home.icon', ['name' => 'members'])<span>{{ __('terms.admin_home.members') }}</span>
            </a>
        </li>
        <li class="flex">
            @include('partials.admin-home.more', ['variant' => 'bottom'])
        </li>
    </ul>
</nav>
