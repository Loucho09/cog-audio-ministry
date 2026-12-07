{{-- Super-admin only: All branches + each branch, real links (?branch=ID). Pills; the current one looks like the active admin nav pill. $branches, $branch. --}}
@if ($isSuper && $branches->isNotEmpty())
    @php
        $chip = 'inline-flex min-h-11 items-center rounded-full border px-4 text-sm font-medium transition-colors duration-fast focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-dark';
        $on = 'border-text bg-text font-semibold text-background';
        $off = 'border-border bg-surface text-body hover:bg-text/5 hover:text-text';
    @endphp
    <nav aria-label="{{ __('terms.admin_home.switcher') }}" data-branch-switcher data-enter class="flex flex-wrap items-center gap-2">
        <span class="mr-1 w-full font-mono text-[0.6875rem] font-medium uppercase tracking-[0.08em] text-muted sm:w-auto">{{ __('terms.admin_home.switcher') }}</span>
        <a href="{{ $homeUrl(null) }}" @if ($branch === null) aria-current="true" @endif class="{{ $chip }} {{ $branch === null ? $on : $off }}">{{ __('terms.inbox.all_branches') }}</a>
        @foreach ($branches as $b)
            <a href="{{ $homeUrl($b->id) }}" @if ($branch?->id === $b->id) aria-current="true" @endif class="{{ $chip }} {{ $branch?->id === $b->id ? $on : $off }}">{{ $b->name }}</a>
        @endforeach
    </nav>
@endif
