@props([
    // Branch the page is scoped to (already authorized), null = the user's default. Only changes the Overview badge.
    'branch' => null,
    // Item key to mark active on pages outside Filament (overview | board | equipment-item). Null = Filament decides.
    'current' => null,
    // Overview badge when the page already counted the To do list.
    'todoCount' => null,
])
{{-- The one admin navigation (admin nav fix 2026-12-07, V14 mix): every Filament page (BODY_START render hook), /roster, /dashboard
     for admins and /admin/equipment/labels render this component, so the menu never changes between pages.
     Items, order, labels, icons, badges and visibility: App\Support\AdminNavigation (Filament's own navigation + permission checks).
     PC (1024+): top bar (logo pill, pill nav with the main items + More, bell, user chip) + 64px icon rail.
     Tablet (640-1023): top bar + the same rail, labels as tooltips (hover and keyboard focus).
     Phone (<640): slim top bar + bottom tabs (Overview, Week board, raised Scan, Alerts, More). "More" opens one sheet everywhere.
     Utilities: the site build on Blade pages, the scoped .cog-admin-home build (no preflight) inside Filament and on the labels page. --}}
@php
    $user = auth()->user();
    $menu = app(\App\Support\AdminNavigation::class)->for($user, $branch, $current, $todoCount);
    $main = collect($menu['main']);
    $groups = $menu['groups'];
    $whereLabel = $menu['where'] !== '' ? __('terms.admin_home.admin_label', ['where' => mb_strtoupper($menu['where'])]) : null;
    $overview = $main->firstWhere('key', 'overview') ?? $main->first();
    $tabs = $main->whereIn('key', ['overview', 'week-board'])->values();
    $tabs = $tabs->count() === 2 ? $tabs : $main->take(2)->values();
    $tabKeys = $tabs->pluck('key')->all();
    $moreActive = collect($groups)->flatten(1)->contains('active', true);
    $scanActive = request()->routeIs('equipment.scanner');
    $alertsActive = request()->routeIs('notifications.*');
    $unread = app(\App\Support\LiveNotices::class)->page($user)['unread'];

    $words = preg_split('/\s+/', trim($user->name)) ?: [];
    $initials = mb_strtoupper(mb_substr($words[0] ?? '', 0, 1).(count($words) > 1 ? mb_substr(end($words), 0, 1) : ''));

    // One badge style everywhere (pill nav, rail, sheet): solid button blue, white mono count, full pill.
    $badge = 'inline-flex h-5 min-w-5 shrink-0 items-center justify-center rounded-full bg-button px-1.5 font-mono text-[0.6875rem] font-semibold leading-none text-white';
    $pillBox = 'sm:rounded-full sm:border sm:border-border sm:bg-surface sm:shadow-card';
    $focus = 'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-dark';
    $railGroup = 'flex flex-col items-center gap-1 rounded-full border border-border bg-surface p-1 shadow-card';
    $railBtn = 'group relative flex h-11 w-11 items-center justify-center rounded-full transition-colors duration-fast '.$focus;
    $tip = 'pointer-events-none absolute left-full top-1/2 z-header ml-3 -translate-y-1/2 whitespace-nowrap rounded-full bg-text px-3 py-1 font-mono text-xs text-background opacity-0 motion-safe:transition-opacity motion-safe:duration-fast group-hover:opacity-100 group-focus-visible:opacity-100';
    $menuLink = 'flex min-h-11 w-full items-center gap-3 rounded-full px-4 text-left text-base text-text transition-colors duration-fast hover:bg-text/5 sm:text-sm '.$focus;
    $sheetLink = 'flex min-h-11 items-center justify-between gap-3 rounded-full px-4 text-[0.9375rem] transition-colors duration-fast '.$focus;
    $sheetOn = 'bg-text font-semibold text-background';
    $sheetOff = 'text-text hover:bg-text/5';
    $groupLabel = 'px-4 pb-1 pt-3 font-mono text-[0.6875rem] uppercase tracking-[0.06em] text-muted';
    $icon = fn (string $name, string $class = 'h-5 w-5') => svg($name, $class.' shrink-0', ['aria-hidden' => 'true'])->toHtml();
@endphp
<div data-admin-nav class="cog-admin-home" x-data="{
    more: false,
    from: null,
    openMore(trigger) { this.from = trigger; this.more = true; this.$nextTick(() => this.$refs.panel.querySelector('a[href], button')?.focus()) },
    closeMore() { this.more = false; this.from?.focus() },
    trap(e) {
        const items = [...this.$refs.panel.querySelectorAll('a[href], button:not([disabled])')];
        if (! items.length) return;
        const first = items[0], last = items[items.length - 1];
        if (! this.$refs.panel.contains(document.activeElement)) { e.preventDefault(); first.focus(); }
        else if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
        else if (! e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
    },
}" @keydown.escape.window="if (more) closeMore()">

    {{-- Top bar (every size) --}}
    <header data-admin-topbar class="sticky top-0 z-30 w-full bg-background font-sans">
        <div class="flex h-16 items-center gap-2 px-3 sm:gap-3 sm:px-4 lg:px-5">
            <a href="{{ $overview['url'] ?? url('/admin') }}" data-admin-brand class="flex min-h-11 min-w-0 items-center gap-2 rounded-full transition-opacity duration-fast hover:opacity-80 sm:py-1 sm:pl-1 sm:pr-4 lg:pr-1 xl:pr-4 {{ $pillBox }} {{ $focus }}">
                <x-site.logo class="h-9 w-9" />
                <span class="min-w-0 leading-tight sm:hidden">
                    <span class="block truncate text-sm font-bold text-text">{{ config('ministry.name') }}</span>
                    @if ($whereLabel)<span class="block truncate font-mono text-[0.6875rem] tracking-[0.06em] text-muted">{{ $whereLabel }}</span>@endif
                </span>
                <span class="hidden min-w-0 leading-tight sm:block lg:hidden xl:block">
                    <span class="block whitespace-nowrap text-sm font-bold tracking-tight text-text">{{ config('ministry.name') }}</span>
                    @if ($whereLabel)<span data-admin-where class="block whitespace-nowrap font-mono text-[0.6875rem] tracking-[0.06em] text-muted">{{ $whereLabel }}</span>@endif
                </span>
            </a>

            {{-- PC: pill nav with the main items, then More --}}
            <div class="hidden min-w-0 flex-1 justify-center lg:flex">
                <nav aria-label="{{ __('terms.admin_home.menu') }}" data-admin-pills class="rounded-full border border-border bg-surface p-1 shadow-card">
                    <ul class="flex items-center gap-0.5">
                        @foreach ($main as $item)
                            <li>
                                <a href="{{ $item['url'] }}" data-nav-item="{{ $item['key'] }}" @if ($item['active']) aria-current="page" @endif
                                    @class(['flex min-h-10 items-center gap-1.5 whitespace-nowrap rounded-full px-3 text-sm font-medium transition-colors duration-fast xl:px-4', $focus,
                                        'bg-text text-background' => $item['active'], 'text-body hover:bg-text/5 hover:text-text' => ! $item['active']])>
                                    <span data-nav-label>{{ $item['label'] }}</span>
                                    @if ($item['badge'] !== null)<span data-nav-badge class="{{ $badge }}">{{ $item['badge'] }}</span>@endif
                                </a>
                            </li>
                        @endforeach
                        <li>
                            <button type="button" data-nav-item="more" x-on:click="openMore($el)" x-bind:aria-expanded="more.toString()" aria-expanded="false" aria-controls="admin-more"
                                @class(['flex min-h-10 items-center gap-1 whitespace-nowrap rounded-full px-3 text-sm font-medium transition-colors duration-fast xl:px-4', $focus,
                                    'bg-text text-background' => $moreActive, 'text-body hover:bg-text/5 hover:text-text' => ! $moreActive])>
                                <span data-nav-label>{{ __('terms.admin_home.more') }}</span>
                                <x-tabler-icon name="chevron-down" class="h-4 w-4" />
                            </button>
                        </li>
                    </ul>
                </nav>
            </div>

            <div class="ml-auto flex shrink-0 items-center gap-1 sm:gap-2">
                <div class="{{ $pillBox }} sm:p-0.5">
                    <x-notification-bell />
                </div>

                {{-- User chip + menu. Phone: bottom sheet. Tablet/PC: dropdown under the chip. --}}
                <div x-data="{ open: false }" @keydown.escape.window="if (open) { open = false; $refs.chip.focus() }" class="sm:relative">
                    <button type="button" x-ref="chip" data-user-menu-button @click="open = !open" :aria-expanded="open.toString()" aria-expanded="false" aria-haspopup="true" aria-controls="admin-user-menu"
                        aria-label="{{ __('terms.shell.account_menu', ['name' => $user->name]) }}"
                        class="flex min-h-11 items-center gap-2 rounded-full transition-colors duration-fast hover:bg-text/5 sm:p-1 md:pr-3 {{ $pillBox }} {{ $focus }}">
                        <span aria-hidden="true" class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-text font-mono text-sm font-semibold text-background sm:h-9 sm:w-9">{{ $initials }}</span>
                        <span class="hidden min-w-0 max-w-[13rem] text-left leading-tight md:block lg:hidden xl:block">
                            <span class="block truncate text-sm font-semibold text-text">{{ $user->name }}</span>
                            @if ($menu['where'] !== '')<span class="block truncate font-mono text-[0.6875rem] uppercase tracking-[0.06em] text-muted">{{ $menu['where'] }}</span>@endif
                        </span>
                        <x-tabler-icon name="chevron-down" class="hidden h-4 w-4 text-muted md:block lg:hidden xl:block" />
                    </button>

                    <div x-show="open" x-cloak style="display: none" @click="open = false" class="fixed inset-0 z-40 bg-console/40 sm:hidden" aria-hidden="true"></div>

                    <div id="admin-user-menu" x-show="open" x-cloak style="display: none" @click.outside="if (! $refs.chip.contains($event.target)) open = false"
                        x-transition:enter="motion-safe:transition motion-safe:duration-base motion-safe:ease-out-soft"
                        x-transition:enter-start="opacity-0 motion-safe:translate-y-4 sm:motion-safe:-translate-y-1"
                        x-transition:enter-end="opacity-100 translate-y-0"
                        class="fixed inset-x-0 bottom-0 z-50 rounded-t-card border border-border bg-surface p-3 pb-[calc(0.75rem+env(safe-area-inset-bottom))] shadow-lift sm:absolute sm:inset-x-auto sm:bottom-auto sm:right-0 sm:top-full sm:mt-2 sm:w-72 sm:rounded-card sm:pb-3">
                        <div class="mb-2 flex items-center gap-3 px-3 py-2">
                            <span aria-hidden="true" class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-text font-mono text-sm font-semibold text-background">{{ $initials }}</span>
                            <div class="min-w-0">
                                <p class="truncate font-semibold text-text">{{ $user->name }}</p>
                                @if ($whereLabel)<p class="truncate font-mono text-[0.6875rem] tracking-[0.06em] text-muted">{{ $whereLabel }}</p>@endif
                            </div>
                        </div>
                        <ul class="flex flex-col gap-0.5 border-t border-border pt-2">
                            <li><a href="{{ route('profile.edit') }}" class="{{ $menuLink }}"><x-tabler-icon name="user" class="h-5 w-5 text-muted" />{{ __('Profile') }}</a></li>
                            <li><a href="{{ route('settings.edit') }}" data-settings-link class="{{ $menuLink }}"><x-tabler-icon name="adjustments-horizontal" class="h-5 w-5 text-muted" />{{ __('settings.link') }}</a></li>
                            <li><a href="{{ route('password.change') }}" class="{{ $menuLink }}"><x-tabler-icon name="lock" class="h-5 w-5 text-muted" />{{ __('Change password') }}</a></li>
                            @can('preview-site')
                                <li>
                                    {{-- A POST form (not a link) so another site cannot start the preview (App\Support\SitePreview, 30 minutes). --}}
                                    <form method="POST" action="{{ route('site-preview.start') }}">
                                        @csrf
                                        <button type="submit" data-preview-site-link class="{{ $menuLink }}"><x-tabler-icon name="home" class="h-5 w-5 text-muted" />{{ __('terms.admin_home.view_homepage') }}</button>
                                    </form>
                                </li>
                            @endcan
                            <li class="flex min-h-11 items-center justify-between gap-3 pl-4 sm:hidden">
                                <span class="text-base text-text" aria-hidden="true">{{ __('terms.shell.theme') }}</span>
                                <x-site.theme-toggle x-on:theme-change.window="dark = $event.detail.dark" />
                            </li>
                            <li class="mt-1 border-t border-border pt-1">
                                <form method="POST" action="{{ route('logout') }}" data-submit-guard>
                                    @csrf
                                    <button type="submit" class="{{ $menuLink }}"><x-tabler-icon name="logout" class="h-5 w-5 text-muted" />{{ __('terms.admin_home.log_out') }}</button>
                                </form>
                            </li>
                        </ul>
                        <button type="button" @click="open = false; $refs.chip.focus()" class="mt-2 flex min-h-11 w-full items-center justify-center rounded-full border border-border text-base font-medium text-text hover:bg-text/5 sm:hidden {{ $focus }}">{{ __('terms.shell.close_menu') }}</button>
                    </div>
                </div>
            </div>
        </div>
    </header>

    {{-- Icon rail (640+): theme toggle, the main items + More (labels as tooltips), log out --}}
    <aside data-admin-rail class="fixed bottom-0 left-0 top-16 z-30 hidden w-16 flex-col items-center gap-4 overflow-visible py-4 font-sans sm:flex">
        <div class="{{ $railGroup }}">
            <x-site.theme-toggle x-on:theme-change.window="dark = $event.detail.dark" />
        </div>

        <nav aria-label="{{ __('terms.admin_home.side_nav') }}" class="{{ $railGroup }}">
            <ul class="flex flex-col items-center gap-1">
                @foreach ($main as $item)
                    <li>
                        <a href="{{ $item['url'] }}" data-nav-item="{{ $item['key'] }}" @if ($item['active']) aria-current="page" @endif
                            @class([$railBtn, 'bg-text text-background' => $item['active'], 'text-body hover:bg-text/5 hover:text-text' => ! $item['active']])>
                            {!! $icon($item['icon']) !!}
                            <span data-nav-label class="{{ $tip }}">{{ $item['label'] }}</span>
                            @if ($item['badge'] !== null)<span data-nav-badge class="absolute -right-1 -top-1 ring-2 ring-surface {{ $badge }}">{{ $item['badge'] }}</span>@endif
                        </a>
                    </li>
                @endforeach
                <li>
                    <button type="button" data-nav-item="more" x-on:click="openMore($el)" x-bind:aria-expanded="more.toString()" aria-expanded="false" aria-controls="admin-more"
                        @class([$railBtn, 'bg-text text-background' => $moreActive, 'text-body hover:bg-text/5 hover:text-text' => ! $moreActive])>
                        @include('partials.admin-home.icon', ['name' => 'more', 'class' => 'h-5 w-5'])
                        <span data-nav-label class="{{ $tip }}">{{ __('terms.admin_home.more') }}</span>
                    </button>
                </li>
            </ul>
        </nav>

        <div class="mt-auto {{ $railGroup }}">
            <form method="POST" action="{{ route('logout') }}" data-submit-guard>
                @csrf
                <button type="submit" class="{{ $railBtn }} text-body hover:bg-text/5 hover:text-text">
                    <x-tabler-icon name="logout" class="h-5 w-5" />
                    <span class="{{ $tip }}">{{ __('terms.admin_home.log_out') }}</span>
                </button>
            </form>
        </div>
    </aside>

    {{-- Phone bottom tabs (<640) --}}
    <nav aria-label="{{ __('terms.admin_home.bottom_nav') }}" data-admin-bottom
        x-data="{ unread: {{ (int) $unread }} }"
        x-effect="if ($store.notices && $store.notices.unread !== null) unread = $store.notices.unread"
        class="fixed inset-x-0 bottom-0 z-30 border-t border-border bg-surface pb-[env(safe-area-inset-bottom)] font-sans sm:hidden">
        @php
            $tabLink = 'flex min-h-11 w-full flex-col items-center justify-center gap-0.5 text-xs focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-primary-dark';
            $tabIcon = 'relative flex h-7 w-12 items-center justify-center rounded-full';
        @endphp
        <ul class="grid h-16 grid-cols-5 items-center">
            @foreach ($tabs as $item)
                <li>
                    <a href="{{ $item['url'] }}" data-nav-item="{{ $item['key'] }}" @if ($item['active']) aria-current="page" @endif @class([$tabLink, 'font-semibold text-text' => $item['active'], 'text-body' => ! $item['active']])>
                        <span @class([$tabIcon, 'bg-text text-background' => $item['active']])>
                            {!! $icon($item['icon']) !!}
                            @if ($item['badge'] !== null)<span data-nav-badge class="absolute -right-0.5 -top-1.5 ring-2 ring-surface {{ $badge }}">{{ $item['badge'] }}</span>@endif
                        </span>
                        <span data-nav-label class="whitespace-nowrap">{{ $item['label'] }}</span>
                    </a>
                </li>
            @endforeach
            <li class="col-start-3 row-start-1 flex justify-center">
                <a href="{{ route('equipment.scanner') }}" data-nav-item="scan" aria-label="{{ __('terms.things.scan_gear') }}" @if ($scanActive) aria-current="page" @endif
                    class="-mt-7 flex h-14 w-14 items-center justify-center rounded-full bg-button text-white shadow-card ring-4 ring-background transition-transform duration-fast active:scale-95 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-primary-dark">
                    <x-tabler-icon name="qrcode" class="h-6 w-6" />
                    <span data-nav-label class="sr-only">{{ __('terms.things.scan_gear') }}</span>
                </a>
            </li>
            <li class="col-start-4 row-start-1">
                <a href="{{ route('notifications.index') }}" data-nav-item="alerts" @if ($alertsActive) aria-current="page" @endif @class([$tabLink, 'font-semibold text-text' => $alertsActive, 'text-body' => ! $alertsActive])>
                    <span @class([$tabIcon, 'bg-text text-background' => $alertsActive])>
                        <x-tabler-icon name="bell" class="h-5 w-5" />
                        <span x-show="unread > 0" @style(['display: none' => $unread < 1]) class="absolute right-2 top-0.5 h-2.5 w-2.5 rounded-full border-2 border-surface bg-live dark:bg-live-dot" aria-hidden="true"></span>
                    </span>
                    <span data-nav-label>{{ __('terms.shell.alerts') }}</span><span x-show="unread > 0" @style(['display: none' => $unread < 1]) class="sr-only"> {{ __('terms.shell.new') }}</span>
                </a>
            </li>
            <li class="col-start-5 row-start-1">
                <button type="button" data-nav-item="more" x-on:click="openMore($el)" x-bind:aria-expanded="more.toString()" aria-expanded="false" aria-controls="admin-more"
                    @class([$tabLink, 'font-semibold text-text' => $moreActive, 'text-body' => ! $moreActive])>
                    <span @class([$tabIcon, 'bg-text text-background' => $moreActive])>@include('partials.admin-home.icon', ['name' => 'more', 'class' => 'h-5 w-5'])</span>
                    <span data-nav-label>{{ __('terms.admin_home.more') }}</span>
                </button>
            </li>
        </ul>
    </nav>

    {{-- "More": one dialog for every size. Phone: bottom sheet (also lists the main items that are not tabs). Tablet: panel by the rail.
         PC: panel under the pill nav. Focus moves in, Tab stays inside, Escape or the backdrop closes it and returns focus. --}}
    <div id="admin-more" x-show="more" x-cloak style="display: none" role="dialog" aria-modal="true" aria-labelledby="admin-more-title" data-focus-trap x-on:keydown.tab="trap($event)"
        class="fixed inset-0 z-50 flex items-end justify-center font-sans sm:items-start sm:justify-start sm:pl-20 sm:pt-[4.5rem] lg:justify-center lg:pl-0">
        <div x-on:click="closeMore()" class="absolute inset-0 bg-console/40 sm:bg-console/10" aria-hidden="true"></div>

        <div x-ref="panel" class="relative flex max-h-[85dvh] w-full max-w-md flex-col rounded-t-card border border-border bg-surface pb-[env(safe-area-inset-bottom)] shadow-lift sm:max-h-[calc(100dvh-6rem)] sm:w-80 sm:rounded-card sm:pb-0">
            <div class="flex items-center justify-between gap-3 border-b border-border px-4 py-2">
                <h2 id="admin-more-title" class="text-base font-bold text-text">{{ __('terms.admin_home.all_pages') }}</h2>
                <button type="button" x-on:click="closeMore()" aria-label="{{ __('terms.admin_home.close') }}" class="inline-flex h-11 w-11 items-center justify-center rounded-full text-body hover:bg-text/5 {{ $focus }}">
                    <x-tabler-icon name="x" class="h-5 w-5" />
                </button>
            </div>

            <ul class="flex flex-col gap-0.5 overflow-y-auto px-2 py-2">
                @foreach ($main->reject(fn ($item) => in_array($item['key'], $tabKeys, true)) as $item)
                    <li class="sm:hidden">
                        <a href="{{ $item['url'] }}" data-nav-item="{{ $item['key'] }}" @if ($item['active']) aria-current="page" @endif class="{{ $sheetLink }} {{ $item['active'] ? $sheetOn : $sheetOff }}">
                            <span data-nav-label>{{ $item['label'] }}</span>
                            @if ($item['badge'] !== null)<span data-nav-badge class="{{ $badge }}">{{ $item['badge'] }}</span>@endif
                        </a>
                    </li>
                @endforeach
                @foreach ($groups as $label => $items)
                    <li class="{{ $groupLabel }}">{{ $label }}</li>
                    @foreach ($items as $item)
                        <li>
                            <a href="{{ $item['url'] }}" data-nav-item="{{ $item['key'] }}" @if ($item['active']) aria-current="page" @endif class="{{ $sheetLink }} {{ $item['active'] ? $sheetOn : $sheetOff }}">
                                <span class="flex items-center gap-3">{!! $icon($item['icon'], 'h-5 w-5 opacity-70') !!}<span data-nav-label>{{ $item['label'] }}</span></span>
                                @if ($item['badge'] !== null)<span data-nav-badge class="{{ $badge }}">{{ $item['badge'] }}</span>@endif
                            </a>
                        </li>
                    @endforeach
                @endforeach
            </ul>
        </div>
    </div>
</div>
