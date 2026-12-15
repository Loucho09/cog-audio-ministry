{{-- The member menu (accounts Platinum S6), on every page that uses layouts/app. Same parts and look as the admin menu
     (resources/css/admin-menu.css, .an-*), so sizes, badges and focus never differ.
     PC (1024+): one sticky row, brand + branch | white pill bar (Home, Duties, Scan gear, Alerts, Profile, More) | bell + initials.
     Phone and tablet (<1024): slim sticky top bar + fixed bottom bar (Home, Duties, raised Scan button, Alerts, Me).
     Duties opens My schedule (route member.page, duties). More (PC) and Me (phone) open the "Me" page, which lists Profile and every
     other member page (Days I can't serve, My training, Announcements, Invite a friend, My branch).
     Settings, Change password, dark mode and Log out are in the initials menu. --}}
@php
    $user = auth()->user();
    $branch = $user->branch?->name;
    $unread = app(\App\Support\LiveNotices::class)->page($user)['unread'];
    $on = fn (string ...$routes) => request()->routeIs(...$routes);
    $onPage = fn (string $page) => $on('member.page') && request()->route('page') === $page;
    $morePages = $on('member.page') && ! in_array(request()->route('page'), ['duties', 'me'], true);
    // Bottom bar: duties still waiting for this member's yes or no (same rule as Home: assigned, not started yet), and own photo on Me.
    $toAnswer = \App\Models\DutyAssignment::query()
        ->where('user_id', $user->id)
        ->where('status', \App\Enums\DutyStatus::Assigned)
        ->whereHas('event', fn ($q) => $q->where('starts_at', '>', now()))
        ->count();
    $mePhoto = \App\Support\ProfilePhoto::url($user);

    // page = this exact page; section = a page that belongs to the item (one gear item, the settings).
    $items = [
        'home' => ['label' => __('terms.home.home'), 'url' => route('dashboard'), 'icon' => 'home', 'page' => $on('dashboard'), 'section' => false],
        'duties' => ['label' => __('terms.shell.duties'), 'url' => route('member.page', 'duties'), 'icon' => 'calendar', 'page' => $onPage('duties'), 'section' => false],
        'scan' => ['label' => __('terms.things.scan_gear'), 'url' => route('equipment.scanner'), 'icon' => 'qrcode', 'page' => $on('equipment.scanner'), 'section' => $on('equipment.scan')],
        'alerts' => ['label' => __('terms.shell.alerts'), 'url' => route('notifications.index'), 'icon' => 'bell', 'page' => $on('notifications.*'), 'section' => false],
        'profile' => ['label' => __('terms.shell.profile'), 'url' => route('profile.edit'), 'icon' => 'user', 'page' => $on('profile.*'), 'section' => $on('settings.*')],
        // PC: "More"; phone and tablet: "Me" in place of Profile (the Me page lists Profile first).
        'more' => ['label' => __('terms.home.more'), 'url' => route('member.page', 'me'), 'icon' => 'user', 'page' => $onPage('me'), 'section' => $morePages],
    ];
    $currentByHash = [];
@endphp
<div data-member-nav data-member-navbar class="an-nav" x-data="{ unread: {{ (int) $unread }}, hash: window.location.hash }" x-on:hashchange.window="hash = window.location.hash" x-effect="if ($store.notices && $store.notices.unread !== null) unread = $store.notices.unread">
    <header class="an-top">
        <div class="an-row">
            {{-- The user's own home, never `/` (App\Support\HomeRedirect). --}}
            <a href="{{ \App\Support\HomeRedirect::url($user) }}" data-brand-link class="an-brand an-focus" aria-label="{{ config('ministry.name') }}{{ $branch ? ', '.$branch : '' }}">
                <x-site.logo class="an-logo" />
                <span class="an-name">
                    <b>{{ config('ministry.name') }}</b>
                    @if ($branch)<small title="{{ $branch }}">{{ $branch }}</small>@endif
                </span>
            </a>

            <nav aria-label="{{ __('terms.shell.main_nav') }}" data-member-pills class="an-pills">
                <ul>
                    @foreach ($items as $key => $item)
                        <li>
                            <a href="{{ $item['url'] }}" data-nav-item="{{ $key }}" @if ($item['page']) aria-current="page" @endif @isset($currentByHash[$key]) x-bind:aria-current="{{ $currentByHash[$key] }}" @endisset @class(['an-link an-focus', 'is-active' => $item['section']])>{{ $item['label'] }}</a>
                        </li>
                    @endforeach
                </ul>
            </nav>

            <x-nav-tools menu-id="user-menu" :where="$branch" :email="$user->email" :loading-text="__('Logging out…')" />
        </div>
    </header>

    <nav aria-label="{{ __('terms.shell.tabs') }}" data-member-bottom class="an-dock">
        <ul>
            @foreach ($items as $key => $item)
                {{-- Phone and tablet: Me (the Me page, which lists Profile first) takes Profile's place. --}}
                @continue($key === 'profile')
                @php
                    if ($key === 'more') {
                        $item['section'] = $item['section'] || $on('profile.*', 'settings.*');
                    }
                @endphp
                <li>
                    @if ($key === 'scan')
                        <a href="{{ $item['url'] }}" data-nav-item="scan" aria-label="{{ $item['label'] }}" @if ($item['page']) aria-current="page" @endif class="an-plus an-focus"><x-tabler-icon name="qrcode" /><span class="an-plus-label" aria-hidden="true">{{ __('terms.shell.scan') }}</span></a>
                    @else
                        <a href="{{ $item['url'] }}" data-nav-item="{{ $key }}" @if ($item['page']) aria-current="page" @endif @isset($currentByHash[$key]) x-bind:aria-current="{{ $currentByHash[$key] }}" @endisset @class(['an-tab an-focus', 'is-active' => $item['section']])>
                            <span class="an-tab-icon">
                                @if ($key === 'more')
                                    <span data-nav-me @class(['an-tab-me', 'an-tab-me-photo' => $mePhoto])>@if ($mePhoto)<img src="{{ $mePhoto }}" alt="" width="28" height="28" loading="lazy">@else{{ \App\Support\Initials::of($user->name) }}@endif</span>
                                @else
                                    <x-tabler-icon :name="$item['icon']" />
                                @endif
                            </span>
                            <span>{{ $key === 'more' ? __('terms.home.me') : $item['label'] }}</span>
                            @if ($key === 'duties' && $toAnswer > 0)
                                <span data-nav-duty-badge class="an-badge an-badge-alert" aria-hidden="true">{{ $toAnswer > 9 ? '9+' : $toAnswer }}</span>
                                <span class="sr-only">{{ trans_choice('terms.shell.to_answer', $toAnswer, ['count' => $toAnswer]) }}</span>
                            @endif
                            @if ($key === 'alerts')
                                {{-- Follows the live count (x-live-notices) without a reload; the server count is the first paint. --}}
                                <span data-nav-badge x-show="unread > 0" x-text="unread > 9 ? '9+' : unread" @style(['display: none' => $unread < 1]) class="an-badge" aria-hidden="true">{{ $unread > 9 ? '9+' : $unread }}</span>
                                <span x-show="unread > 0" @style(['display: none' => $unread < 1]) class="sr-only">{{ __('terms.shell.new') }}</span>
                            @endif
                        </a>
                    @endif
                </li>
            @endforeach
        </ul>
    </nav>
</div>
