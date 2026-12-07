{{-- Member home header (V14): mono date, "Good morning, [first name]" (the page's only h1), and the to-do count when something needs the member.
     The bell and avatar live in the app shell top bar. $greeting comes from DashboardController (AdminHome::greeting). --}}
@php
    $fullName = trim(auth()->user()->name);
    $firstName = \Illuminate\Support\Str::before($fullName, ' ') ?: $fullName;
    $today = now()->timezone(config('app.timezone'));
@endphp
<header data-enter class="flex flex-col gap-1.5">
    <p class="font-mono text-xs font-medium uppercase tracking-[0.08em] text-muted">
        <time datetime="{{ $today->toDateString() }}">{{ $today->format('l, F j') }}</time>
    </p>
    <h1 class="break-words text-[1.75rem] font-bold leading-tight tracking-[-0.01em] text-text sm:text-4xl">{{ __('terms.home.greeting', ['greeting' => __($greeting), 'name' => $firstName]) }}</h1>
    @if ($home->current !== null)
        <p class="text-[0.9375rem] text-body sm:text-base">{{ trans_choice('terms.home.count', $home->actionCount) }}</p>
    @endif
</header>
