{{-- Admin home header (design lock). Phone (below md): mono "ADMIN · BRANCH" + "Hi, name" (the bell is in the admin nav top bar), then the h1; no buttons
     (the "+" in the bottom menu replaces them). Tablet (md to xl): "Good morning, name · branch", h1, then Add event + New announcement on their own row.
     PC (xl): "Good morning, name · Dec 1 – 7", h1, the two buttons on the right. The h1 number is the To do count.
     Uses $inbox, $weekRange, $greeting, $links, $where. --}}
@php
    $name = trim(auth()->user()->name);
    $firstName = explode(' ', $name)[0] ?? '';
    $btn = 'inline-flex min-h-11 items-center whitespace-nowrap rounded-full px-5 text-sm font-semibold transition-colors duration-fast focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-dark';
@endphp
<header data-enter class="flex flex-col gap-4 md:gap-3 xl:flex-row xl:flex-wrap xl:items-end xl:justify-between">
    <div class="flex items-center justify-between gap-3 md:hidden">
        <div class="flex min-w-0 flex-col gap-0.5">
            <p class="font-mono text-[0.6875rem] font-medium tracking-[0.08em] text-muted">{{ __('terms.admin_home.admin_label', ['where' => mb_strtoupper($where)]) }}</p>
            <p class="truncate text-lg font-bold leading-tight text-text">{{ __('terms.admin_home.hi', ['name' => $firstName]) }}</p>
        </div>
    </div>

    <div class="flex min-w-0 flex-col gap-0.5">
        <p class="hidden text-sm text-body md:block xl:hidden">{{ __('terms.admin_home.greeting_where', ['greeting' => __($greeting), 'name' => $name, 'where' => $where]) }}</p>
        <p class="hidden text-[0.9375rem] text-body xl:block">{{ __('terms.admin_home.greeting', ['greeting' => __($greeting), 'name' => $name, 'range' => $weekRange]) }}</p>
        <h1 class="break-words text-[1.75rem] font-bold leading-tight tracking-[-0.01em] text-text md:text-3xl xl:text-4xl">
            @if ($inbox->isEmpty())
                {{ __('terms.admin_home.all_set') }}
            @else
                {{ trans_choice('terms.admin_home.heading', $inbox->count(), ['count' => $inbox->count()]) }}
            @endif
        </h1>
    </div>

    <div class="hidden gap-2.5 md:flex md:flex-wrap">
        <a href="{{ $links['event'] }}" class="{{ $btn }} border border-control bg-surface text-text shadow-card hover:bg-background">{{ __('terms.admin_home.add_event') }}</a>
        <a href="{{ $links['announcement'] }}" class="{{ $btn }} bg-button text-white hover:brightness-110 focus-visible:ring-offset-2">{{ __('terms.admin_home.new_announcement') }}</a>
    </div>
</header>
