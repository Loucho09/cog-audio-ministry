{{-- Admin home header: greeting + week, the h1 count, the two main buttons, bell. $inbox, $weekRange, $greeting, $links. --}}
@php $initial = mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)); @endphp
<header class="flex flex-wrap items-end justify-between gap-x-4 gap-y-3">
    <div class="min-w-0 leading-tight">
        <p class="text-[0.9375rem] text-body">{{ __('terms.admin_home.greeting', ['greeting' => __($greeting), 'name' => auth()->user()->name, 'range' => $weekRange]) }}</p>
        <h1 class="mt-1 text-2xl font-bold tracking-[-0.01em] text-text lg:text-3xl">
            @if ($inbox->isEmpty())
                {{ __('terms.inbox.all_clear') }}
            @else
                {{ trans_choice('terms.admin_home.heading', $inbox->count(), ['count' => $inbox->count()]) }}
            @endif
        </h1>
    </div>
    <div class="flex flex-wrap items-center gap-2.5">
        <a href="{{ $links['event'] }}" class="inline-flex min-h-11 items-center rounded-console border border-control bg-surface px-4 text-sm font-semibold text-text hover:bg-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-dark">{{ __('terms.admin_home.add_event') }}</a>
        <a href="{{ $links['announcement'] }}" class="inline-flex min-h-11 items-center rounded-console bg-button px-4 text-sm font-semibold text-white hover:brightness-110 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-dark focus-visible:ring-offset-2">{{ __('terms.admin_home.new_announcement') }}</a>
        <x-notification-bell />
        <a href="{{ route('profile.edit') }}" aria-label="{{ __('terms.home.my_profile') }}" class="hidden h-11 w-11 items-center justify-center rounded-full bg-primary/10 text-base font-bold text-primary-dark focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-dark lg:flex dark:text-primary"><span aria-hidden="true">{{ $initial }}</span></a>
    </div>
</header>
