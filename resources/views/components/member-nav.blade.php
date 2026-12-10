{{-- The member menu (accounts Platinum S6), on every page that uses layouts/app. Same parts and look as the admin menu
     (resources/css/admin-menu.css, .an-*), so sizes, badges and focus never differ.
     PC (1024+): one sticky row, brand + branch | white pill bar (Home, Duties, Scan gear, Alerts, Profile) | bell + initials.
     Phone and tablet (<1024): slim sticky top bar + fixed bottom bar (Home, Duties, raised Scan button, Alerts, Me).
     Duties has no page of its own: it opens "My upcoming duties" on the member home. While the address ends in #duties-heading, Duties is
     the current item instead of Home (in the browser only; the server always marks Home).
     Settings, Change password, dark mode and Log out are in the initials menu. --}}
@php
    $user = auth()->user();
    $branch = $user->branch?->name;
    $unread = app(\App\Support\LiveNotices::class)->page($user)['unread'];
    $on = fn (string ...$routes) => request()->routeIs(...$routes);

    // page = this exact page; section = a page that belongs to the item (one gear item, the settings).
    $items = [
        'home' => ['label' => __('terms.home.home'), 'url' => route('dashboard'), 'icon' => 'home', 'page' => $on('dashboard'), 'section' => false],
        'duties' => ['label' => __('terms.shell.duties'), 'url' => route('dashboard').'#duties-heading', 'icon' => 'calendar', 'page' => false, 'section' => false],
        'scan' => ['label' => __('terms.things.scan_gear'), 'url' => route('equipment.scanner'), 'icon' => 'qrcode', 'page' => $on('equipment.scanner'), 'section' => $on('equipment.scan')],
        'alerts' => ['label' => __('terms.shell.alerts'), 'url' => route('notifications.index'), 'icon' => 'bell', 'page' => $on('notifications.*'), 'section' => false],
        'profile' => ['label' => __('terms.shell.profile'), 'url' => route('profile.edit'), 'icon' => 'user', 'page' => $on('profile.*'), 'section' => $on('settings.*')],
    ];
    $duties = "hash === '#duties-heading'";
    $currentByHash = $on('dashboard') ? ['home' => $duties." ? null : 'page'", 'duties' => $duties." ? 'page' : null"] : [];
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
                <li>
                    @if ($key === 'scan')
                        <a href="{{ $item['url'] }}" data-nav-item="scan" aria-label="{{ $item['label'] }}" @if ($item['page']) aria-current="page" @endif class="an-plus an-focus"><x-tabler-icon name="qrcode" /></a>
                    @else
                        <a href="{{ $item['url'] }}" data-nav-item="{{ $key }}" @if ($item['page']) aria-current="page" @endif @isset($currentByHash[$key]) x-bind:aria-current="{{ $currentByHash[$key] }}" @endisset @class(['an-tab an-focus', 'is-active' => $item['section']])>
                            <x-tabler-icon :name="$item['icon']" />
                            <span>{{ $key === 'profile' ? __('terms.home.me') : $item['label'] }}</span>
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
