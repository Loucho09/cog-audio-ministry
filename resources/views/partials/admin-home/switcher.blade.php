{{-- Super-admin only: All branches + each branch, real links (?branch=ID). $branches, $branch. --}}
@if ($isSuper && $branches->isNotEmpty())
    @php
        $chip = 'inline-flex min-h-11 items-center rounded-console border px-3.5 text-sm font-medium focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-dark';
        $on = 'border-primary-dark bg-primary/10 font-semibold text-primary-dark dark:border-primary dark:text-primary';
        $off = 'border-border bg-surface text-body hover:bg-background';
    @endphp
    <nav aria-label="{{ __('terms.admin_home.switcher') }}" data-branch-switcher class="flex flex-wrap items-center gap-2">
        <span class="mr-1 font-mono text-[0.6875rem] uppercase tracking-[0.06em] text-body">{{ __('terms.admin_home.switcher') }}</span>
        <a href="{{ route('dashboard') }}" @if ($branch === null) aria-current="true" @endif class="{{ $chip }} {{ $branch === null ? $on : $off }}">{{ __('terms.inbox.all_branches') }}</a>
        @foreach ($branches as $b)
            <a href="{{ route('dashboard', ['branch' => $b->id]) }}" @if ($branch?->id === $b->id) aria-current="true" @endif class="{{ $chip }} {{ $branch?->id === $b->id ? $on : $off }}">{{ $b->name }}</a>
        @endforeach
    </nav>
@endif
