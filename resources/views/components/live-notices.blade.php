@props([
    // False when the script is printed elsewhere (Filament: in <head> via STYLES_AFTER, before Livewire's Alpine starts).
    'withScript' => true,
])
{{-- Live notification pop-ups (brain/Features/live-notifications.md). Signed-in users only; one per page (@once).
     Phone: stack at the top, full width. Tablet/PC (sm+): top right, 384px. V14 app cards (rounded-card + shadow-lift), tokens only, light + dark.
     The wrapper carries .cog-admin-home so the scoped Tailwind build styles it inside Filament too (tailwind.admin-home.config.js).
     Escape closes the newest pop-up (unless a menu or dropdown is open). --}}
@auth
    @if ($withScript)
        <x-live-notices-script />
    @endif
    @once
        @php
            $snap = app(\App\Support\LiveNotices::class)->snapshot(auth()->user());
            $config = [
                'url' => route('notifications.live', absolute: false),
                'allUrl' => route('notifications.index', absolute: false),
                'moreText' => __('terms.live.more'),
                'after' => $snap['after'],
                'known' => $snap['known'],
                'unread' => $snap['unread'],
            ];
            $link = 'inline-flex min-h-11 items-center rounded-full px-2 text-sm font-semibold text-primary-dark underline-offset-2 hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-dark dark:text-primary';
        @endphp
        {{-- Wrapper: the scoped build's utilities match descendants of .cog-admin-home only. --}}
        <div class="cog-admin-home">
            <section
                data-live-notices
                aria-label="{{ __('terms.live.region') }}"
                x-data="liveNotices(@js($config))"
                @keydown.escape.window="if (toasts.length && !$event.defaultPrevented && !document.querySelector('[aria-expanded=true][aria-controls]:not(.fi-sidebar-group-collapse-btn):not(.fi-layout-sidebar-toggle-btn):not(.fi-topbar-open-sidebar-btn):not(.fi-topbar-close-sidebar-btn), [aria-expanded=true][aria-haspopup], dialog[open], .fi-modal-open')) dismiss(toasts[0].id)"
                class="pointer-events-none fixed inset-x-3 top-3 z-[70] sm:inset-x-auto sm:right-4 sm:top-4 sm:w-96"
            >
                <div aria-live="polite" class="flex flex-col gap-2">
                    <template x-for="toast in toasts" :key="toast.id">
                        <div
                            class="pointer-events-auto flex items-start gap-3 rounded-card border border-border bg-surface py-2 pl-3 pr-1 text-text shadow-lift dark:border-control"
                            x-transition:enter="motion-safe:transition motion-safe:duration-200 motion-safe:ease-out"
                            x-transition:enter-start="opacity-0 motion-safe:-translate-y-2"
                            x-transition:enter-end="opacity-100 translate-y-0"
                            x-transition:leave="motion-safe:transition motion-safe:duration-150 motion-safe:ease-in"
                            x-transition:leave-start="opacity-100"
                            x-transition:leave-end="opacity-0"
                            @mouseenter="pause(toast.id)"
                            @mouseleave="if (!$el.contains(document.activeElement)) resume(toast.id)"
                            @focusin="pause(toast.id)"
                            @focusout="if (!$el.contains($event.relatedTarget)) resume(toast.id)"
                        >
                            <span class="mt-3 h-2 w-2 shrink-0 rounded-full bg-signal" aria-hidden="true"></span>
                            <div class="min-w-0 flex-1 pt-1.5">
                                <p class="font-mono text-[0.6875rem] uppercase tracking-[0.06em] text-body">{{ __('terms.live.new') }}</p>
                                <p class="mt-0.5 line-clamp-2 break-words text-sm font-semibold text-text" x-text="toast.title"></p>
                                <p class="mt-0.5 truncate text-sm text-body" x-show="toast.text" x-text="toast.text"></p>
                                {{-- "More new notifications": a plain link to the notifications page. --}}
                                <a x-show="toast.more" :href="toast.url" class="-ml-2 {{ $link }}">{{ __('terms.live.see_all') }}</a>
                                {{-- One notification: POST marks it read and opens it. The token is refreshed from the page meta at submit; @csrf is the fallback. --}}
                                <form x-show="!toast.more" method="POST" :action="toast.url" data-submit-guard @submit="freshToken($el)">
                                    @csrf
                                    <button type="submit" class="-ml-2 {{ $link }}">{{ __('terms.live.open') }}</button>
                                </form>
                            </div>
                            <button type="button" @click="dismiss(toast.id)" class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-full text-body hover:bg-text/5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-dark" aria-label="{{ __('terms.live.close') }}">
                                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                                </svg>
                            </button>
                        </div>
                    </template>
                </div>
            </section>
        </div>
    @endonce
@endauth
