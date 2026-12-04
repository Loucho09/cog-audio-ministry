{{-- Bell + dropdown. Data comes from the view composer in AppServiceProvider.
     variant="round" (admin home phone header, design lock): white circle with a 1px border and a small red dot when anything is unread. --}}
@props(['variant' => 'default'])
<div x-data="{ open: false, unread: {{ (int) $unreadCount }} }" x-effect="if ($store.notices && $store.notices.unread !== null) unread = $store.notices.unread" @keydown.escape.window="if (open) { open = false; $refs.bell.focus() }" @click.outside="open = false" @focusout="if (open && !$el.contains($event.relatedTarget)) open = false" class="sm:relative">
    <button
        type="button"
        x-ref="bell"
        @click="open = !open"
        :aria-expanded="open"
        aria-haspopup="dialog"
        aria-controls="notification-panel"
        {{-- The label repeats the badge text (9+ when over 9) so the visible text is part of the accessible name (WCAG 2.5.3). Two labels on purpose: the static one is the first paint (and no-JS); Alpine's x-bind replaces it when the live count changes. --}}
        aria-label="{{ __('terms.live.bell_label', ['count' => $unreadCount > 9 ? '9+' : $unreadCount]) }}"
        x-bind:aria-label="@js(__('terms.live.bell_label')).replace(':count', unread > 9 ? '9+' : unread)"
        @class([
            'relative inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-full text-text transition-colors duration-200 hover:bg-text/5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-dark',
            'border border-border bg-surface dark:border-control' => $variant === 'round',
        ])
    >
        <svg class="{{ $variant === 'round' ? 'h-5 w-5' : 'h-6 w-6' }}" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0" />
        </svg>
        {{-- The badge follows the live store (x-live-notices) without a reload; the server count is the first paint. --}}
        @if ($variant === 'round')
            <span x-show="unread > 0" @style(['display: none' => $unreadCount < 1]) class="absolute right-[0.5625rem] top-2 h-[0.5625rem] w-[0.5625rem] rounded-full border-2 border-surface bg-live dark:bg-live-dot" aria-hidden="true"></span>
        @else
            <span x-show="unread > 0" x-text="unread > 9 ? '9+' : unread" @style(['display: none' => $unreadCount < 1]) class="absolute right-0.5 top-0.5 flex h-5 min-w-5 items-center justify-center rounded-full bg-accent px-1 text-[0.6875rem] font-bold leading-none text-white dark:text-background" aria-hidden="true">{{ $unreadCount > 9 ? '9+' : $unreadCount }}</span>
        @endif
    </button>

    <div
        id="notification-panel"
        role="dialog"
        aria-labelledby="notification-panel-title"
        x-show="open"
        x-cloak
        x-transition:enter="transition ease-out duration-150"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        class="absolute inset-x-0 top-full z-50 border-b border-text/15 bg-surface shadow-lg sm:inset-x-auto sm:right-0 sm:mt-2 sm:w-96 sm:rounded-console sm:border"
    >
        <div class="flex items-center justify-between gap-3 px-4 pb-1 pt-3">
            <h2 id="notification-panel-title" class="text-sm font-semibold text-text">{{ __('Notifications') }}</h2>
            @if ($unreadCount > 0)
                <form method="POST" action="{{ route('notifications.read-all') }}">
                    @csrf
                    <button type="submit" class="min-h-11 rounded-console px-2 text-sm font-medium text-primary-dark dark:text-primary underline-offset-2 hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-dark">{{ __('Mark all as read') }}</button>
                </form>
            @endif
        </div>

        {{-- More came in after this page loaded: the list below is from page load, so point to the full list. --}}
        <p x-show="unread > {{ (int) $unreadCount }}" x-cloak class="mx-4 mb-1 mt-1 flex items-center gap-2 text-sm text-text">
            <span class="h-2 w-2 shrink-0 rounded-full bg-signal" aria-hidden="true"></span>
            <span>{{ __('terms.live.bell_more') }} <a href="{{ route('notifications.index') }}" class="font-medium text-primary-dark underline underline-offset-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-dark dark:text-primary">{{ __('terms.live.bell_more_link') }}</a></span>
        </p>

        <div class="max-h-[60vh] overflow-y-auto px-1 pb-1">
            @forelse ($latest as $notification)
                <x-notification-item :notification="$notification" />
            @empty
                <p class="px-4 py-6 text-center text-sm text-text/70">{{ __("You're all caught up.") }}</p>
            @endforelse
        </div>

        <div class="border-t border-text/15 px-2 py-1 text-center">
            <a href="{{ route('notifications.index') }}" class="inline-flex min-h-11 items-center rounded-console px-3 text-sm font-medium text-primary-dark dark:text-primary underline-offset-2 hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-dark">{{ __('See all') }}</a>
        </div>
    </div>
</div>
