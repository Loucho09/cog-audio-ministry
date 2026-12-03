{{-- Admin home header. Phone (below md): "ADMIN · BRANCH" + "Hi, first name" with the bell on the right, h1 full width below. Tablet and PC: greeting line, h1, the two buttons, bell. Only one bell is printed. Below md the two wrappers use `contents`, so their children sit in one header row. Uses $inbox, $weekRange, $greeting, $links, $where. --}}
@php
    $name = trim(auth()->user()->name);
    $firstName = explode(' ', $name)[0] ?? '';
    $initial = mb_strtoupper(mb_substr($name, 0, 1));
@endphp
<header class="flex flex-wrap items-end justify-between gap-x-4 gap-y-3">
    <div class="contents md:block md:min-w-0 md:leading-tight">
        <div class="order-1 min-w-0 flex-1 leading-tight md:hidden">
            <p class="font-mono text-[0.6875rem] tracking-[0.06em] text-body">{{ __('terms.admin_home.admin_label', ['where' => mb_strtoupper($where)]) }}</p>
            <p class="mt-1 text-lg font-bold leading-tight text-text">{{ __('terms.admin_home.hi', ['name' => $firstName]) }}</p>
        </div>

        <p class="hidden text-[0.9375rem] text-body md:block">{{ __('terms.admin_home.greeting', ['greeting' => __($greeting), 'name' => $name, 'range' => $weekRange]) }}</p>
        <h1 class="order-3 mt-0 w-full break-words text-2xl font-bold tracking-[-0.01em] text-text md:mt-1 md:w-auto lg:text-3xl">
            @if ($inbox->isEmpty())
                {{ __('terms.inbox.all_clear') }}
            @else
                {{ trans_choice('terms.admin_home.heading', $inbox->count(), ['count' => $inbox->count()]) }}
            @endif
        </h1>
    </div>

    <div class="contents md:flex md:flex-wrap md:items-center md:gap-2.5">
        <a href="{{ $links['event'] }}" class="hidden min-h-11 items-center rounded-console border border-control bg-surface px-4 text-sm font-semibold text-text hover:bg-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-dark md:inline-flex">{{ __('terms.admin_home.add_event') }}</a>
        <a href="{{ $links['announcement'] }}" class="hidden min-h-11 items-center rounded-console bg-button px-4 text-sm font-semibold text-white hover:brightness-110 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-dark focus-visible:ring-offset-2 md:inline-flex">{{ __('terms.admin_home.new_announcement') }}</a>
        <div class="order-2 flex shrink-0">
            <x-notification-bell />
        </div>
        <a href="{{ route('profile.edit') }}" aria-label="{{ __('terms.home.my_profile') }}" class="hidden h-11 w-11 items-center justify-center rounded-full bg-primary/10 text-base font-bold text-primary-dark focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-dark lg:flex dark:text-primary"><span aria-hidden="true">{{ $initial }}</span></a>
    </div>
</header>
