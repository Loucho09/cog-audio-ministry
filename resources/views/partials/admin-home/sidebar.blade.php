{{-- Admin side navigation, PC (xl, 1280px+) only, as in desktop-1440.png: white strip with a 1px right line, name + "ADMIN · BRANCH",
     the eight menu items (same names and order as the Filament sidebar: the six top items, then Gear and Training), "View homepage as visitor" at the bottom. Tablet: rail.blade.php, phone: bottom-menu.blade.php.
     $nav = AdminHome::nav() (current item, links, counts). Full height, sticky; used by the admin shell (layouts/admin, filament/pages/overview). --}}
@php
    $item = 'flex min-h-11 items-center justify-between gap-3 rounded-console px-3 text-[0.9375rem] text-body hover:bg-text/5 hover:text-text focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-dark';
    $active = 'bg-primary/10 font-semibold text-primary-dark hover:bg-primary/10 hover:text-primary-dark dark:text-primary dark:hover:text-primary';
    $links = $nav['links'];
    $menu = [
        'overview' => [__('terms.admin_home.overview'), $nav['overviewUrl']],
        'board' => [__('terms.admin_home.week_board'), $links['board']],
        'applications' => [__('terms.admin_home.applications'), $links['applications']],
        'members' => [__('terms.admin_home.members'), $links['members']],
        'announcements' => [__('terms.admin_home.announcements'), $links['announcements']],
        'reports' => [__('terms.admin_home.reports'), $links['reports']],
        'gear' => [__('terms.admin_home.gear'), $links['gear']],
        'training' => [__('terms.admin_home.training'), $links['training']],
    ];
@endphp
<nav aria-label="{{ __('terms.admin_home.menu') }}" data-admin-sidebar class="hidden xl:sticky xl:top-0 xl:flex xl:h-screen xl:w-[13.75rem] xl:shrink-0 xl:flex-col xl:gap-1 xl:border-r xl:border-border xl:bg-surface xl:px-4 xl:py-6 dark:xl:border-control">
    <div class="flex flex-col gap-0.5 px-3 pb-[1.375rem]">
        <p class="whitespace-nowrap text-lg font-extrabold leading-tight text-text">{{ config('ministry.name') }}</p>
        <p class="font-mono text-[0.6875rem] tracking-[0.06em] text-body">{{ __('terms.admin_home.admin_label', ['where' => mb_strtoupper($nav['where'])]) }}</p>
    </div>

    @foreach ($menu as $key => [$label, $href])
        <a href="{{ $href }}" @if ($nav['current'] === $key) aria-current="page" @endif class="{{ $item }} {{ $nav['current'] === $key ? $active : '' }}">
            <span>{{ $label }}</span>
            @if ($key === 'overview' && $nav['todoCount'] > 0)
                <span class="rounded-console bg-button px-[0.4375rem] py-0.5 font-mono text-xs font-normal text-white">{{ $nav['todoCount'] }}</span>
            @elseif ($key === 'applications' && $nav['applications'] > 0)
                <span class="font-mono text-[0.6875rem] tracking-[0.06em] text-primary-dark dark:text-primary">{{ $nav['applications'] }}</span>
            @endif
        </a>
    @endforeach

    @can('preview-site')
        <form method="POST" action="{{ route('site-preview.start') }}" class="mt-auto">
            @csrf
            <button type="submit" data-preview-site-link class="{{ $item }} w-full whitespace-nowrap text-left text-sm"><span>{{ __('terms.admin_home.view_homepage') }}</span></button>
        </form>
    @endcan
</nav>
