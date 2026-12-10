{{-- Bell + dropdown. Data comes from the view composer in AppServiceProvider.
     variant="round" (the admin menu, x-admin-nav): white circle with a 1px border, the unread count in a blue badge on its edge.
     Look of the list: .an-notes in resources/css/admin-menu.css, so it is the same on the member pages, /roster and in the panel. --}}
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
        <span x-show="unread > 0" x-text="unread > 9 ? '9+' : unread" @style(['display: none' => $unreadCount < 1]) @class([
            'absolute flex h-5 min-w-5 items-center justify-center rounded-full px-1 text-[0.6875rem] font-bold leading-none text-white dark:text-background',
            '-right-1 -top-1 bg-button dark:bg-primary' => $variant === 'round',
            'right-0.5 top-0.5 bg-accent' => $variant !== 'round',
        ]) aria-hidden="true">{{ $unreadCount > 9 ? '9+' : $unreadCount }}</span>
    </button>

    <div id="notification-panel" role="dialog" aria-labelledby="notification-panel-title" x-show="open" x-cloak class="an-notes">
        <div class="an-notes-head">
            <h2 id="notification-panel-title" class="an-notes-title">{{ __('Notifications') }}</h2>
            @if ($unreadCount > 0)
                <form method="POST" action="{{ route('notifications.read-all') }}">
                    @csrf
                    <button type="submit" class="an-text-link an-focus">{{ __('Mark all as read') }}</button>
                </form>
            @endif
        </div>

        {{-- More came in after this page loaded: the list below is from page load, so point to the full list. --}}
        <p x-show="unread > {{ (int) $unreadCount }}" x-cloak class="an-notes-more">
            {{ __('terms.live.bell_more') }} <a href="{{ route('notifications.index') }}" class="an-text-link an-focus">{{ __('terms.live.bell_more_link') }}</a>
        </p>

        <div class="an-notes-list">
            @forelse ($latest as $notification)
                <x-notification-item :notification="$notification" />
            @empty
                <p class="an-notes-empty">{{ __("You're all caught up.") }}</p>
            @endforelse
        </div>

        <div class="an-notes-foot">
            <a href="{{ route('notifications.index') }}" class="an-text-link an-focus">{{ __('See all') }}</a>
        </div>
    </div>
</div>
