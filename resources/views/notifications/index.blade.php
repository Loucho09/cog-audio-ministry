{{-- Alerts (the menu item "Alerts"): every notification of the signed-in person, newest first, 20 per page, grouped by the day they came in
     (app timezone). Tabs Unread (first, with the count of every unread alert, all pages) / All / Swaps filter the rows of this page in the browser (Alpine); no extra queries, and without
     JavaScript every row shows. With nothing unread here, Unread shows the "all caught up" card (phone messages and My schedule) and the
     history under it. Swaps = cover and swap notifications (their type names a swap). --}}
@php
    $tz = config('app.timezone');
    $groups = $notifications->getCollection()
        ->groupBy(fn ($notification) => $notification->created_at->copy()->timezone($tz)->isToday() ? 'today' : 'earlier');
    $groups = collect(['today', 'earlier'])->filter(fn ($key) => $groups->has($key))->mapWithKeys(fn ($key) => [$key => $groups[$key]]);
    $unreadOnPage = $notifications->getCollection()->whereNull('read_at')->count();
    // Already counted for the bell of this page (App\Support\LiveNotices reads once per request).
    $unread = app(\App\Support\LiveNotices::class)->page(auth()->user())['unread'];
    $isSwap = fn ($notification) => str_contains(strtolower($notification->type.' '.($notification->data['type'] ?? '')), 'swap');
    $hasSwaps = $notifications->getCollection()->contains($isSwap);
    $isMember = ! auth()->user()->isAdminRole();
    // Which tabs show a row: Unread shows unread rows, and every row when nothing on this page is unread (the history under the card).
    $showOn = fn (bool $unreadRow, bool $swapRow) => implode(' || ', array_filter([
        "tab === 'all'",
        $unreadRow || $unreadOnPage === 0 ? "tab === 'unread'" : null,
        $swapRow ? "tab === 'swaps'" : null,
    ]));
@endphp

<x-account-page :title="__('terms.notices_page.title')" :sub="__('terms.notices_page.lead')">
    @if ($hasUnread)
        <x-slot:actions>
            <form method="POST" action="{{ route('notifications.read-all') }}" data-mark-all data-submit-guard>
                @csrf
                <button type="submit" class="cog-head-btn">{{ __('Mark all as read') }}</button>
            </form>
        </x-slot:actions>
    @endif

    <div x-data="{ tab: 'unread' }" class="ac-stack">
        <div data-enter data-inbox-tabs role="group" aria-label="{{ __('terms.notices_page.filter') }}" class="ac-tabs">
            @foreach (['unread', 'all', 'swaps'] as $key)
                <button type="button" @click="tab = '{{ $key }}'" :aria-pressed="(tab === '{{ $key }}').toString()" aria-pressed="{{ $key === 'unread' ? 'true' : 'false' }}" class="ov-btn mh-chip">{{ __('terms.notices_page.'.$key) }}@if ($key === 'unread' && $unread > 0) · <span data-unread-total>{{ $unread }}</span><span class="sr-only"> ({{ trans_choice('terms.notices_page.unread_count', $unread, ['count' => $unread]) }})</span>@endif</button>
            @endforeach
        </div>

        @if ($unreadOnPage === 0)
            <x-member-state data-enter x-show="tab === 'unread'" data-empty="{{ $notifications->isEmpty() ? 'all' : 'unread' }}" aria-label="{{ __('terms.notices_page.unread') }}" icon="bell-check"
                :title="$unread > 0 ? __('terms.notices_page.no_unread_here') : __('terms.notices_page.caught_up')"
                :hint="$unread > 0 ? __('terms.notices_page.unread_elsewhere') : __('terms.notices_page.empty_hint')">
                @if ($isMember)
                    <a href="{{ route('settings.edit') }}#phone" class="ov-btn ov-btn-main" data-turn-on>{{ __('terms.notices_page.turn_on') }}</a>
                    <a href="{{ route('member.page', 'duties') }}" class="ov-link">{{ __('terms.states.view_schedule') }}</a>
                @endif
            </x-member-state>
        @endif

        @unless ($hasSwaps)
            <x-member-state x-show="tab === 'swaps'" style="display: none" data-empty="swaps" icon="arrows-exchange"
                :title="__('terms.notices_page.no_swaps')" :hint="__('terms.notices_page.no_swaps_hint')" />
        @endunless

        @foreach ($groups as $key => $items)
            @php
                $groupUnread = $items->whereNull('read_at')->isNotEmpty();
                $groupSwaps = $items->contains($isSwap);
            @endphp
            <section data-enter data-group="{{ $key }}" aria-labelledby="alerts-{{ $key }}" class="mh-alert-group" x-show="{{ $showOn($groupUnread, $groupSwaps) }}">
                <h2 id="alerts-{{ $key }}" class="mh-group-label">{{ __('terms.notices_page.'.$key) }}</h2>
                <ul class="mh-alert-list">
                    @foreach ($items as $notification)
                        <li x-show="{{ $showOn($notification->read_at === null, $isSwap($notification)) }}" @if ($isSwap($notification)) data-swap @endif>
                            <x-notification-item :notification="$notification" look="page" />
                        </li>
                    @endforeach
                </ul>
            </section>
        @endforeach

        @if ($unreadOnPage > 0 && $unreadOnPage < $unread)
            <p x-show="tab === 'unread'" style="display: none" data-unread-elsewhere class="ov-note">{{ __('terms.notices_page.unread_elsewhere') }}</p>
        @endif
    </div>

        {{ $notifications->links('components.pager') }}
</x-account-page>
