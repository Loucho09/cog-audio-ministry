@props([
    // Branch the page is scoped to (already authorized), null = the user's default. Only changes the Overview badge.
    'branch' => null,
    // Item key to mark active on pages outside Filament (overview | board | equipment-item). Null = Filament decides.
    'current' => null,
    // Overview badge when the page already counted the To do list.
    'todoCount' => null,
])
{{-- The one admin navigation (admin nav fix 2026-12-07; accounts Platinum S2, 2026-12-10): every Filament page (BODY_START render hook),
     /roster, /dashboard for admins and /admin/equipment/labels render this component, so the menu never changes between pages.
     Items, order, labels, icons, badges and visibility: App\Support\AdminNavigation (Filament's own navigation + permission checks).
     PC (1024+): one sticky row, brand | white pill bar (main items + More) | bell + initials.
     Phone and tablet (<1024): slim sticky top bar + fixed bottom bar (Overview, Week board, + Add, Join, More).
     More and Add are the same centered pop-up with icon boxes at every size. Look: resources/css/admin-menu.css (.an-*), loaded by the site
     build and the panel skin, so it is identical on every page. --}}
@php
    $user = auth()->user();
    $menu = app(\App\Support\AdminNavigation::class)->for($user, $branch, $current, $todoCount);
    $main = collect($menu['main']);
    $overview = $main->firstWhere('key', 'overview') ?? $main->first();
    $tabs = $main->whereIn('key', ['overview', 'week-board'])->values();
    $join = $main->firstWhere('key', 'join-application');

    // PC: the items after the fourth leave the pill bar when the window is narrow (they stay in More).
    $wide = 4;
    $groupActive = collect($menu['groups'])->flatten(1)->contains('active', true);
    $narrowActive = $main->slice($wide)->contains('active', true);
    $dockMoreActive = $groupActive || $main->whereNotIn('key', ['overview', 'week-board', 'join-application'])->contains('active', true);

    // More: every page except the two tabs, by group (the group names are for screen readers).
    $pages = [__('terms.admin_home.main_pages') => $main->whereNotIn('key', $tabs->pluck('key'))->values()->all()] + $menu['groups'];

    $where = $menu['where'] !== '' ? __('terms.admin_home.brand_where', ['where' => $menu['where']]) : null;

    $menuLink = 'an-focus flex min-h-11 w-full items-center gap-3 rounded-full px-3 text-left text-[0.9375rem] text-text hover:bg-text/5';
    $icon = fn (string $name) => svg($name, '', ['aria-hidden' => 'true'])->toHtml();
@endphp
<x-sign-in-as-banner />
<x-photo-reminder-strip />
<div data-admin-nav class="cog-admin-home an-nav" x-data="{
    dialog: null,
    from: null,
    show(name, trigger) { this.from = trigger; this.dialog = name; this.$nextTick(() => this.$refs[name].querySelector('a[href], button')?.focus()) },
    hide() { this.dialog = null; this.from?.focus() },
    trap(e) {
        const panel = this.$refs[this.dialog];
        const items = panel ? [...panel.querySelectorAll('a[href], button:not([disabled])')] : [];
        if (! items.length) return;
        const first = items[0], last = items[items.length - 1];
        if (! panel.contains(document.activeElement)) { e.preventDefault(); first.focus(); }
        else if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
        else if (! e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
    },
}" x-effect="document.documentElement.classList.toggle('an-lock', dialog !== null)" @keydown.escape.window="if (dialog) hide()">

    <header data-admin-topbar class="an-top">
        <div class="an-row">
            <a href="{{ $overview['url'] ?? url('/admin') }}" data-admin-brand class="an-brand an-focus" aria-label="{{ config('ministry.name') }}{{ $where ? ', '.$where : '' }}">
                <x-site.logo class="an-logo" />
                <span class="an-name">
                    <b>{{ config('ministry.name') }}</b>
                    @if ($where)<small data-admin-where title="{{ $menu['where'] }}">{{ $where }}</small>@endif
                </span>
            </a>

            {{-- PC: the main items, then More --}}
            <nav aria-label="{{ __('terms.admin_home.menu') }}" data-admin-pills class="an-pills">
                <ul>
                    @foreach ($main as $item)
                        <li @if ($loop->index >= $wide) data-narrow @endif>
                            <a href="{{ $item['url'] }}" data-nav-item="{{ $item['key'] }}" @if ($item['active']) aria-current="page" @endif class="an-link an-focus">
                                <span data-nav-label>{{ $item['label'] }}</span>
                                @if ($item['badge'] !== null)<span data-nav-badge class="an-badge">{{ $item['badge'] }}</span>@endif
                            </a>
                        </li>
                    @endforeach
                    <li>
                        <button type="button" data-nav-item="more" x-on:click="show('more', $el)" x-bind:aria-expanded="(dialog === 'more').toString()" aria-expanded="false" aria-haspopup="dialog" aria-controls="admin-more"
                            @class(['an-link an-focus', 'is-active' => $groupActive, 'is-active-narrow' => $narrowActive])>
                            <span data-nav-label>{{ __('terms.admin_home.more') }}</span>
                        </button>
                    </li>
                </ul>
            </nav>

            <x-nav-tools menu-id="admin-user-menu" :where="$where">
                {{-- The help button goes in with the bell, so on PC it shares the bar's right column (as its own grid item it pushed the bell and photo onto a second row, over the page). --}}
                <x-slot:lead>
                    @if ($user->hasAdminAccess())
                        <x-admin-help />
                    @endif
                </x-slot:lead>
                @can('preview-site')
                    <li>
                        {{-- A POST form (not a link) so another site cannot start the preview (App\Support\SitePreview, 30 minutes). --}}
                        <form method="POST" action="{{ route('site-preview.start') }}">
                            @csrf
                            <button type="submit" data-preview-site-link class="{{ $menuLink }}"><x-tabler-icon name="home" class="h-5 w-5 shrink-0 text-muted" />{{ __('terms.admin_home.view_homepage') }}</button>
                        </form>
                    </li>
                @endcan
            </x-nav-tools>
        </div>
    </header>

    {{-- Phone and tablet: Overview, Week board, + (Add), Join applications (short label), More. Alerts is the bell in the top bar. --}}
    <nav aria-label="{{ __('terms.admin_home.bottom_nav') }}" data-admin-bottom class="an-dock">
        <ul>
            @foreach ($tabs as $item)
                <li>
                    <a href="{{ $item['url'] }}" data-nav-item="{{ $item['key'] }}" @if ($item['active']) aria-current="page" @endif class="an-tab an-focus">
                        {!! $icon($item['icon']) !!}
                        <span data-nav-label>{{ $item['label'] }}</span>
                        @if ($item['badge'] !== null)<span data-nav-badge class="an-badge">{{ $item['badge'] }}</span>@endif
                    </a>
                </li>
            @endforeach
            <li>
                <button type="button" data-nav-item="add" x-on:click="show('add', $el)" x-bind:aria-expanded="(dialog === 'add').toString()" aria-expanded="false" aria-haspopup="dialog" aria-controls="admin-add" class="an-plus an-focus">
                    <x-tabler-icon name="plus" />
                    <span data-nav-label class="sr-only">{{ __('terms.admin_home.add') }}</span>
                </button>
            </li>
            @if ($join)
                <li>
                    <a href="{{ $join['url'] }}" data-nav-item="{{ $join['key'] }}" @if ($join['active']) aria-current="page" @endif class="an-tab an-focus">
                        {!! $icon($join['icon']) !!}
                        <span data-nav-short aria-hidden="true">{{ __('terms.admin_home.join_short') }}</span><span data-nav-label class="sr-only">{{ $join['label'] }}</span>
                        @if ($join['badge'] !== null)<span data-nav-badge class="an-badge">{{ $join['badge'] }}</span>@endif
                    </a>
                </li>
            @endif
            <li>
                <button type="button" data-nav-item="more" x-on:click="show('more', $el)" x-bind:aria-expanded="(dialog === 'more').toString()" aria-expanded="false" aria-haspopup="dialog" aria-controls="admin-more"
                    @class(['an-tab an-focus', 'is-active' => $dockMoreActive])>
                    @include('partials.admin-home.icon', ['name' => 'more', 'class' => ''])
                    <span data-nav-label>{{ __('terms.admin_home.more') }}</span>
                </button>
            </li>
        </ul>
    </nav>

    {{-- The two pop-ups. Focus moves in, Tab stays inside, Escape, the X or the backdrop closes and returns focus to the button. --}}
    <div id="admin-more" x-show="dialog === 'more'" x-cloak style="display: none" role="dialog" aria-modal="true" aria-labelledby="admin-more-title" data-focus-trap x-on:keydown.tab="trap($event)" class="an-modal">
        <div x-on:click="hide()" class="absolute inset-0 bg-scrim" aria-hidden="true"></div>
        <div x-ref="more" class="an-panel">
            <div class="an-panel-head">
                <h2 id="admin-more-title">{{ __('terms.admin_home.all_pages') }}</h2>
                <button type="button" x-on:click="hide()" aria-label="{{ __('terms.admin_home.close') }}" class="an-close an-focus"><x-tabler-icon name="x" class="h-5 w-5" /></button>
            </div>
            <div class="an-grid">
                @foreach ($pages as $group => $items)
                    @continue($items === [])
                    <ul role="list" aria-label="{{ $group }}">
                        @foreach ($items as $item)
                            <li>
                                <a href="{{ $item['url'] }}" data-nav-item="{{ $item['key'] }}" @if ($item['active']) aria-current="page" @endif class="an-box an-focus">
                                    {!! $icon($item['icon']) !!}
                                    <span data-nav-label>{{ $item['label'] }}</span>
                                    @if ($item['badge'] !== null)<span data-nav-badge class="an-badge">{{ $item['badge'] }}</span>@endif
                                    @if ($item['active'])<x-tabler-icon name="check" class="an-check" />@endif
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endforeach
            </div>
        </div>
    </div>

    <div id="admin-add" x-show="dialog === 'add'" x-cloak style="display: none" role="dialog" aria-modal="true" aria-labelledby="admin-add-title" data-focus-trap x-on:keydown.tab="trap($event)" class="an-modal">
        <div x-on:click="hide()" class="absolute inset-0 bg-scrim" aria-hidden="true"></div>
        <div x-ref="add" class="an-panel">
            <div class="an-panel-head">
                <h2 id="admin-add-title">{{ __('terms.admin_home.add') }}</h2>
                <button type="button" x-on:click="hide()" aria-label="{{ __('terms.admin_home.close') }}" class="an-close an-focus"><x-tabler-icon name="x" class="h-5 w-5" /></button>
            </div>
            <div class="an-grid">
                <ul role="list">
                    @foreach ($menu['add'] as $item)
                        <li>
                            <a href="{{ $item['url'] }}" data-add-item="{{ $item['key'] }}" class="an-box an-focus">
                                {!! $icon($item['icon']) !!}
                                <span data-add-label>{{ $item['label'] }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>
</div>
