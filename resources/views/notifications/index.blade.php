{{-- Alerts (the menu item "Alerts"): every notification of the signed-in person, newest first, 20 per page. The big number = all unread ones.
     Rows are grouped by the day they came in (app timezone). All / Unread filter the rows of this page in the browser (Alpine); no extra
     queries, and without JavaScript every row shows. --}}
@php
    $tz = config('app.timezone');
    $groups = $notifications->getCollection()
        ->groupBy(fn ($notification) => $notification->created_at->copy()->timezone($tz)->isToday() ? 'today' : 'earlier');
    $groups = collect(['today', 'earlier'])->filter(fn ($key) => $groups->has($key))->mapWithKeys(fn ($key) => [$key => $groups[$key]]);
    $unreadOnPage = $notifications->getCollection()->whereNull('read_at')->count();
    // Already counted for the bell of this page (App\Support\LiveNotices reads once per request).
    $unread = app(\App\Support\LiveNotices::class)->page(auth()->user())['unread'];
@endphp

<x-account-page :title="__('Notifications')" :sub="__('terms.notices_page.lead')" :number="$unread" :number-label="trans_choice('terms.notices_page.unread_count', $unread, ['count' => $unread])">
    @if ($hasUnread)
        <x-slot:actions>
            <form method="POST" action="{{ route('notifications.read-all') }}" data-mark-all data-submit-guard>
                @csrf
                <button type="submit" class="cog-head-btn">{{ __('Mark all as read') }}</button>
            </form>
        </x-slot:actions>
    @endif

    @if ($notifications->isEmpty())
        <section data-enter data-empty="all" aria-label="{{ __('Notifications') }}" class="ov-card">
            <div class="ov-row">
                @include('partials.admin-home.ring', ['name' => 'heroicon-o-bell'])
                <div class="ov-row-text">
                    <p class="ov-row-title">{{ __("You're all caught up.") }}</p>
                    <p class="ov-row-hint">{{ __('terms.notices_page.empty_hint') }}</p>
                </div>
            </div>
        </section>
    @else
        <div x-data="{ tab: 'all' }" class="ac-stack">
            <div data-enter data-inbox-tabs role="group" aria-label="{{ __('terms.notices_page.filter') }}" class="ac-tabs">
                @foreach (['all' => null, 'unread' => $unreadOnPage === $unread ? $unread : 0] as $key => $count)
                    <button type="button" @click="tab = '{{ $key }}'" :aria-pressed="(tab === '{{ $key }}').toString()" aria-pressed="{{ $key === 'all' ? 'true' : 'false' }}" class="ov-btn mh-chip">{{ svg('heroicon-o-check', '', ['aria-hidden' => 'true']) }}{{ __('terms.notices_page.'.$key) }}@if ($count > 0) ({{ $count }})@endif</button>
                @endforeach
            </div>

            @foreach ($groups as $key => $items)
                @php($groupUnread = $items->whereNull('read_at')->count())
                <section data-enter data-group="{{ $key }}" aria-labelledby="alerts-{{ $key }}" class="ov-card" @if ($groupUnread === 0) x-show="tab === 'all'" @endif>
                    <div class="ov-card-head">
                        <h2 id="alerts-{{ $key }}" class="ov-title">{{ __('terms.notices_page.'.$key) }}</h2>
                    </div>
                    <ul class="ov-rows ov-rows-lined mh-rows">
                        @foreach ($items as $notification)
                            <li @if ($notification->read_at !== null) x-show="tab === 'all'" @endif>
                                <x-notification-item :notification="$notification" look="page" />
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endforeach

            @if ($unreadOnPage > 0 && $unreadOnPage < $unread)
                <p x-show="tab === 'unread'" style="display: none" data-unread-elsewhere class="ov-note">{{ __('terms.notices_page.unread_elsewhere') }}</p>
            @endif

            @if ($unreadOnPage === 0)
                <section x-show="tab === 'unread'" style="display: none" data-empty="unread" aria-label="{{ __('terms.notices_page.unread') }}" class="ov-card">
                    <div class="ov-row">
                        @include('partials.admin-home.ring', ['name' => 'heroicon-o-bell'])
                        <div class="ov-row-text">
                            <p class="ov-row-title">{{ __($unread > 0 ? 'terms.notices_page.no_unread_here' : 'terms.notices_page.no_unread') }}</p>
                            <p class="ov-row-hint">{{ __($unread > 0 ? 'terms.notices_page.unread_elsewhere' : 'terms.notices_page.no_unread_hint') }}</p>
                        </div>
                    </div>
                </section>
            @endif
        </div>

        {{ $notifications->links('components.pager') }}
    @endif
</x-account-page>
