{{-- Admin side navigation, PC (lg+) only: full sidebar with words. Tablet uses rail.blade.php, phone uses bottom-menu.blade.php. Sticky below the top navbar (h-16). Uses $links, $inbox, $counts, $where. --}}
@php
    $item = 'flex min-h-11 items-center justify-between gap-3 rounded-console px-3 text-[0.9375rem] font-medium text-body hover:bg-text/5 hover:text-text focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-dark';
    $active = 'bg-primary/10 font-semibold text-primary-dark dark:text-primary';
    $todoCount = $inbox->count();
@endphp
<nav aria-label="{{ __('terms.admin_home.menu') }}" data-admin-sidebar class="hidden lg:sticky lg:top-20 lg:flex lg:flex-col lg:gap-1 lg:self-start rounded-console border border-border bg-surface p-4 dark:border-control">
    <div class="px-3 pb-4 pt-1">
        <p class="text-base font-bold leading-tight text-text">{{ config('ministry.name') }}</p>
        <p class="mt-0.5 font-mono text-[0.6875rem] uppercase tracking-[0.06em] text-body">{{ __('terms.admin_home.admin_label', ['where' => mb_strtoupper($where)]) }}</p>
    </div>

    <a href="{{ route('dashboard', array_filter(['branch' => $branch?->id])) }}" aria-current="page" class="{{ $item }} {{ $active }}">
        <span>{{ __('terms.admin_home.overview') }}</span>
        @if ($todoCount > 0)
            <span class="rounded-console bg-button px-2 py-0.5 font-mono text-xs font-semibold text-white">{{ $todoCount }}</span>
        @endif
    </a>
    <a href="{{ $links['board'] }}" class="{{ $item }}"><span>{{ __('terms.admin_home.week_board') }}</span></a>
    <a href="{{ $links['members'] }}" class="{{ $item }}"><span>{{ __('terms.admin_home.members') }}</span></a>
    <a href="{{ $links['applications'] }}" class="{{ $item }}">
        <span>{{ __('terms.admin_home.applications') }}</span>
        @if ($counts->applications > 0)
            <span class="font-mono text-xs text-primary-dark dark:text-primary">{{ $counts->applications }}</span>
        @endif
    </a>
    <a href="{{ $links['announcements'] }}" class="{{ $item }}"><span>{{ __('terms.admin_home.announcements') }}</span></a>
    <a href="{{ $links['gear'] }}" class="{{ $item }}"><span>{{ __('terms.admin_home.gear') }}</span></a>
    <a href="{{ $links['training'] }}" class="{{ $item }}"><span>{{ __('terms.admin_home.training') }}</span></a>
    <a href="{{ $links['reports'] }}" class="{{ $item }}"><span>{{ __('terms.admin_home.reports') }}</span></a>
    <a href="{{ route('settings.edit') }}" data-settings-link class="{{ $item }}"><span>{{ __('settings.link') }}</span></a>

    @can('preview-site')
        <a href="{{ route('site-preview.start') }}" data-preview-site-link class="{{ $item }} mt-6 text-sm text-body"><span>{{ __('terms.admin_home.view_site') }}</span></a>
    @endcan
</nav>
