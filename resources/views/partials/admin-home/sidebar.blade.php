{{-- Admin side navigation, PC (xl, 1280px+) only, as in desktop-1440.png: white strip with a 1px right line, name + "ADMIN · BRANCH",
     eight items, "View homepage as visitor" at the bottom. Tablet uses rail.blade.php, phone bottom-menu.blade.php.
     $inPanel (the /admin home) makes it full height; on /dashboard it sits below the site navbar. Uses $links, $inbox, $counts, $where, $homeUrl. --}}
@php
    $item = 'flex min-h-11 items-center justify-between gap-3 rounded-console px-3 text-[0.9375rem] text-body hover:bg-text/5 hover:text-text focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-dark';
    $todoCount = $inbox->count();
    $height = ($inPanel ?? false) ? 'xl:sticky xl:top-0 xl:h-screen' : 'xl:sticky xl:top-16 xl:h-[calc(100vh-4rem)]';
@endphp
<nav aria-label="{{ __('terms.admin_home.menu') }}" data-admin-sidebar class="hidden {{ $height }} xl:flex xl:w-[13.75rem] xl:shrink-0 xl:flex-col xl:gap-1 xl:border-r xl:border-border xl:bg-surface xl:px-4 xl:py-6 dark:xl:border-control">
    <div class="flex flex-col gap-0.5 px-3 pb-[1.375rem]">
        <p class="whitespace-nowrap text-lg font-extrabold leading-tight text-text">{{ config('ministry.name') }}</p>
        <p class="font-mono text-[0.6875rem] tracking-[0.06em] text-body">{{ __('terms.admin_home.admin_label', ['where' => mb_strtoupper($where)]) }}</p>
    </div>

    <a href="{{ $homeUrl($branch?->id) }}" aria-current="page" class="{{ $item }} bg-primary/10 font-semibold text-primary-dark hover:bg-primary/10 hover:text-primary-dark dark:text-primary dark:hover:text-primary">
        <span>{{ __('terms.admin_home.overview') }}</span>
        @if ($todoCount > 0)
            <span class="rounded-console bg-button px-[0.4375rem] py-0.5 font-mono text-xs text-white">{{ $todoCount }}</span>
        @endif
    </a>
    <a href="{{ $links['board'] }}" class="{{ $item }}"><span>{{ __('terms.admin_home.week_board') }}</span></a>
    <a href="{{ $links['members'] }}" class="{{ $item }}"><span>{{ __('terms.admin_home.members') }}</span></a>
    <a href="{{ $links['applications'] }}" class="{{ $item }}">
        <span>{{ __('terms.admin_home.applications') }}</span>
        @if ($counts->applications > 0)
            <span class="font-mono text-[0.6875rem] tracking-[0.06em] text-primary-dark dark:text-primary">{{ $counts->applications }}</span>
        @endif
    </a>
    <a href="{{ $links['announcements'] }}" class="{{ $item }}"><span>{{ __('terms.admin_home.announcements') }}</span></a>
    <a href="{{ $links['gear'] }}" class="{{ $item }}"><span>{{ __('terms.admin_home.gear') }}</span></a>
    <a href="{{ $links['training'] }}" class="{{ $item }}"><span>{{ __('terms.admin_home.training') }}</span></a>
    <a href="{{ $links['reports'] }}" class="{{ $item }}"><span>{{ __('terms.admin_home.reports') }}</span></a>

    @can('preview-site')
        <a href="{{ route('site-preview.start') }}" data-preview-site-link class="{{ $item }} mt-auto whitespace-nowrap text-sm"><span>{{ __('terms.admin_home.view_homepage') }}</span></a>
    @endcan
</nav>
