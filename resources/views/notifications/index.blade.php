<x-app-layout :title="__('Notifications')">
    @php
        // V14 inbox: rows of this page grouped by the day they came in (app timezone). The All / Unread tabs filter the rendered
        // rows in the browser (Alpine); no extra queries. Without JS every row shows.
        $tz = config('app.timezone');
        $groups = $notifications->getCollection()
            ->groupBy(fn ($notification) => $notification->created_at->copy()->timezone($tz)->isToday() ? 'today' : 'earlier');
        $groups = collect(['today', 'earlier'])->filter(fn ($key) => $groups->has($key))->mapWithKeys(fn ($key) => [$key => $groups[$key]]);
        $unreadOnPage = $notifications->getCollection()->whereNull('read_at')->count();
        $tab = 'inline-flex min-h-11 items-center gap-2 rounded-full px-4 font-mono text-xs font-medium uppercase tracking-[0.12em] transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-signal';
    @endphp

    <div class="mx-auto min-w-0 max-w-3xl space-y-5 sm:space-y-6">
        <header data-enter class="flex flex-wrap items-end justify-between gap-3">
            <div class="min-w-0">
                <h1 class="text-[1.75rem] font-bold leading-tight tracking-[-0.01em] text-text sm:text-4xl">{{ __('Notifications') }}</h1>
                <p class="mt-1.5 text-[0.9375rem] text-body sm:text-base">{{ __('terms.notices_page.lead') }}</p>
            </div>
            @if ($hasUnread)
                <form method="POST" action="{{ route('notifications.read-all') }}" data-mark-all>
                    @csrf
                    <x-button type="submit" look="app" variant="ghost" class="!min-h-11 !px-5">{{ __('Mark all as read') }}</x-button>
                </form>
            @endif
        </header>

        <x-card look="app" data-enter class="!p-2 sm:!p-3" x-data="{ tab: 'all' }">
            <section aria-label="{{ __('Notifications') }}" class="min-w-0">
                @if ($notifications->isEmpty())
                    <div class="flex flex-col items-center px-4 py-12 text-center" data-empty="all">
                        <x-notification-icon class="!h-12 !w-12" />
                        <p class="mt-4 text-base font-semibold text-text">{{ __("You're all caught up.") }}</p>
                        <p class="mt-1 text-sm text-body">{{ __('terms.notices_page.empty_hint') }}</p>
                    </div>
                @else
                    <div class="flex flex-wrap items-center gap-2 px-2 pb-2 pt-2 sm:px-3" role="group" aria-label="{{ __('terms.notices_page.filter') }}" data-inbox-tabs>
                        <button type="button" class="{{ $tab }}" @click="tab = 'all'" :aria-pressed="(tab === 'all').toString()" aria-pressed="true"
                            :class="tab === 'all' ? 'bg-text text-background' : 'bg-text/5 text-text hover:bg-text/10'">{{ __('terms.notices_page.all') }}</button>
                        <button type="button" class="{{ $tab }}" @click="tab = 'unread'" :aria-pressed="(tab === 'unread').toString()" aria-pressed="false"
                            :class="tab === 'unread' ? 'bg-text text-background' : 'bg-text/5 text-text hover:bg-text/10'">
                            {{ __('terms.notices_page.unread') }}
                            @if ($unreadOnPage > 0)
                                <span class="font-mono tabular-nums">{{ $unreadOnPage }}</span>
                            @endif
                        </button>
                    </div>

                    @foreach ($groups as $key => $items)
                        @php $groupUnread = $items->whereNull('read_at')->count(); @endphp
                        <div data-group="{{ $key }}" class="pt-2" @if ($groupUnread === 0) x-show="tab === 'all'" @endif>
                            <h2 class="px-3 pb-1 pt-2 font-mono text-xs font-medium uppercase tracking-[0.08em] text-muted sm:px-4">{{ __('terms.notices_page.'.$key) }}</h2>
                            <ul class="space-y-1" role="list">
                                @foreach ($items as $notification)
                                    <li @if ($notification->read_at !== null) x-show="tab === 'all'" @endif>
                                        <x-notification-item :notification="$notification" look="app" />
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endforeach

                    @if ($unreadOnPage === 0)
                        <div x-show="tab === 'unread'" style="display: none" class="flex flex-col items-center px-4 py-10 text-center" data-empty="unread">
                            <p class="text-base font-semibold text-text">{{ __('terms.notices_page.no_unread') }}</p>
                            <p class="mt-1 text-sm text-body">{{ __('terms.notices_page.no_unread_hint') }}</p>
                        </div>
                    @endif
                @endif
            </section>
        </x-card>

        @if ($notifications->hasPages())
            <div>{{ $notifications->links() }}</div>
        @endif
    </div>
</x-app-layout>
