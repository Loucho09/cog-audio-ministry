{{-- Admin navigation below PC size on every Filament page (LAYOUT_START render hook, AdminPanelProvider), like the design lock
     (docs/design/admin-dashboard/reference): tablet (md to xl) = icon rail as in tablet-834.png, phone (below md) = bottom bar with the raised
     "+" as in phone-390.png. Both "More" buttons open one sheet with the full admin menu (Filament's own navigation, so it always matches the
     PC sidebar and its permissions), Settings, theme, "View homepage as visitor" and Log out. Filament's sidebar is hidden below xl by the skin.
     The /admin home draws its own shell, so this is hidden there (resources/css/filament/admin-home.css).
     Utilities come from the scoped admin-home Tailwind build (.cog-admin-home). The wrapper is display: contents so the rail sits in .fi-layout's row. --}}
@php
    $user = auth()->user();
    $links = \App\Support\AdminLinks::for($user?->hasRole('super-admin') ? null : $user?->branch);
    $here = url()->current();
    $overviewUrl = \App\Filament\Pages\Overview::getUrl();
    $current = match (true) {
        rtrim($here, '/') === rtrim($overviewUrl, '/') => 'overview',
        str_starts_with($here, strtok($links['members'], '?')) => 'members',
        str_starts_with($here, strtok($links['announcements'], '?')) => 'announcements',
        default => null,
    };
    $railItem = 'flex h-[3.875rem] w-[4.75rem] flex-col items-center justify-center gap-1 rounded-console text-[0.6875rem] text-body hover:bg-text/5 hover:text-text focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-dark';
    $railOn = 'bg-primary/10 font-semibold text-primary-dark hover:bg-primary/10 hover:text-primary-dark dark:text-primary dark:hover:text-primary';
    $tab = 'flex min-h-11 w-full flex-col items-center justify-center gap-1 text-[0.6875rem] text-body focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-dark';
    $tabOn = 'font-semibold text-primary-dark dark:text-primary';
    $sheetLink = 'flex min-h-11 items-center justify-between gap-3 rounded-console px-3 text-[0.9375rem] text-text hover:bg-text/5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-dark';
    $rail = [
        'overview' => ['overview', __('terms.admin_home.overview'), $overviewUrl],
        'board' => ['board', __('terms.admin_home.board'), $links['board']],
        'members' => ['members', __('terms.admin_home.members'), $links['members']],
        'announcements' => ['news', __('terms.admin_home.news'), $links['announcements']],
    ];
@endphp
<div data-fi-nav class="cog-admin-home" x-data="{
    open: false,
    from: null,
    theme: localStorage.getItem('filament:theme:mode') || 'system',
    show(trigger) { this.from = trigger; this.open = true; this.$nextTick(() => this.$refs.panel.querySelector('a[href], button')?.focus()) },
    hide() { this.open = false; this.from?.focus() },
    setTheme(mode) { this.theme = mode; this.$dispatch('theme-changed', mode) },
    trap(e) {
        const items = [...this.$refs.panel.querySelectorAll('a[href], button:not([disabled])')];
        if (! items.length) return;
        const first = items[0], last = items[items.length - 1];
        if (! this.$refs.panel.contains(document.activeElement)) { e.preventDefault(); first.focus(); }
        else if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
        else if (! e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
    },
}" @keydown.escape.window="if (open) hide()">
    {{-- Tablet rail --}}
    <nav aria-label="{{ __('terms.admin_home.side_nav') }}" data-fi-rail class="hidden md:sticky md:top-0 md:flex md:h-dvh md:w-24 md:shrink-0 md:flex-col md:items-center md:gap-1.5 md:border-r md:border-border md:bg-surface md:py-5 xl:hidden dark:md:border-control">
        <a href="{{ $overviewUrl }}" class="mb-4 rounded-console px-2 text-sm font-extrabold text-text focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-dark">COG</a>
        @foreach ($rail as $key => [$icon, $label, $href])
            <a href="{{ $href }}" @if ($current === $key) aria-current="page" @endif class="{{ $railItem }} {{ $current === $key ? $railOn : '' }}">
                @include('partials.admin-home.icon', ['name' => $icon, 'class' => 'h-5 w-5'])
                <span>{{ $label }}</span>
            </a>
        @endforeach
        <button type="button" x-on:click="show($el)" x-bind:aria-expanded="open.toString()" aria-expanded="false" aria-controls="fi-admin-more" class="{{ $railItem }} {{ $current === null ? $railOn : '' }}">
            @include('partials.admin-home.icon', ['name' => 'more', 'class' => 'h-5 w-5'])
            <span>{{ __('terms.admin_home.more') }}</span>
        </button>
    </nav>

    {{-- Phone bottom bar --}}
    <nav aria-label="{{ __('terms.admin_home.bottom_nav') }}" data-fi-bottom class="fixed inset-x-0 bottom-0 z-30 border-t border-border bg-surface pb-[env(safe-area-inset-bottom)] md:hidden dark:border-control">
        <ul class="grid h-[4.75rem] grid-cols-5 items-center">
            @foreach (['overview', 'board'] as $key)
                <li>
                    <a href="{{ $rail[$key][2] }}" @if ($current === $key) aria-current="page" @endif class="{{ $tab }} {{ $current === $key ? $tabOn : '' }}">
                        @include('partials.admin-home.icon', ['name' => $rail[$key][0]])<span>{{ $rail[$key][1] }}</span>
                    </a>
                </li>
            @endforeach
            <li class="flex justify-center">
                <a href="{{ $links['announcement'] }}" aria-label="{{ __('terms.admin_home.new_announcement') }}" class="-mt-7 flex h-[3.75rem] w-[3.75rem] items-center justify-center rounded-full bg-button text-white ring-4 ring-background focus-visible:outline-none focus-visible:ring-primary-dark">
                    @include('partials.admin-home.icon', ['name' => 'plus', 'class' => 'h-[1.625rem] w-[1.625rem]'])
                </a>
            </li>
            <li>
                <a href="{{ $links['members'] }}" @if ($current === 'members') aria-current="page" @endif class="{{ $tab }} {{ $current === 'members' ? $tabOn : '' }}">
                    @include('partials.admin-home.icon', ['name' => 'members'])<span>{{ __('terms.admin_home.members') }}</span>
                </a>
            </li>
            <li>
                <button type="button" x-on:click="show($el)" x-bind:aria-expanded="open.toString()" aria-expanded="false" aria-controls="fi-admin-more" class="{{ $tab }} {{ $current === null || $current === 'announcements' ? $tabOn : '' }}">
                    @include('partials.admin-home.icon', ['name' => 'more'])<span>{{ __('terms.admin_home.more') }}</span>
                </button>
            </li>
        </ul>
    </nav>

    {{-- "More" sheet: bottom sheet on phones, centred panel on tablets. A dialog: focus moves in, Tab stays inside, Escape or the backdrop closes it. --}}
    <div id="fi-admin-more" x-show="open" x-cloak role="dialog" aria-modal="true" aria-labelledby="fi-admin-more-title" x-on:keydown.tab="trap($event)" class="fixed inset-0 z-50 flex items-end justify-center md:items-center xl:hidden">
        <div x-on:click="hide()" class="absolute inset-0 bg-black/40" aria-hidden="true"></div>

        <div x-ref="panel" class="relative flex max-h-[85dvh] w-full max-w-md flex-col rounded-t-console border border-border bg-surface pb-[env(safe-area-inset-bottom)] md:rounded-console dark:border-control">
            <div class="flex items-center justify-between gap-3 border-b border-border px-4 py-2 dark:border-control">
                <h2 id="fi-admin-more-title" class="text-base font-bold text-text">{{ __('terms.admin_home.all_pages') }}</h2>
                <button type="button" x-on:click="hide()" aria-label="{{ __('terms.admin_home.close') }}" class="inline-flex h-11 w-11 items-center justify-center rounded-full text-body hover:bg-text/5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-dark">
                    <x-tabler-icon name="x" class="h-5 w-5" />
                </button>
            </div>

            <div class="overflow-y-auto px-4 py-3">
                @foreach (filament()->getNavigation() as $group)
                    @php($items = collect($group->getItems())->filter(fn ($item) => $item->isVisible()))
                    @continue($items->isEmpty())
                    <div class="{{ $loop->first ? '' : 'mt-3' }}">
                        @if (filled($group->getLabel()))
                            <p class="px-3 pb-1 font-mono text-[0.6875rem] uppercase tracking-[0.06em] text-muted">{{ $group->getLabel() }}</p>
                        @endif
                        <ul class="flex flex-col">
                            @foreach ($items as $item)
                                <li>
                                    <a href="{{ $item->getUrl() }}" @if ($item->isActive()) aria-current="page" @endif class="{{ $sheetLink }} {{ $item->isActive() ? $railOn : '' }}">
                                        <span>{{ $item->getLabel() }}</span>
                                        @if (filled($item->getBadge()))
                                            <span class="font-mono text-[0.6875rem] tracking-[0.06em] text-primary-dark dark:text-primary">{{ $item->getBadge() }}</span>
                                        @endif
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach

                <div class="mt-3 border-t border-border pt-3 dark:border-control">
                    <p class="px-3 pb-1 font-mono text-[0.6875rem] uppercase tracking-[0.06em] text-muted" id="fi-admin-theme">{{ __('settings.appearance.heading') }}</p>
                    <div role="group" aria-labelledby="fi-admin-theme" class="grid grid-cols-3 gap-2 px-3 pb-2">
                        @foreach (['light', 'dark', 'system'] as $mode)
                            <button type="button" x-on:click="setTheme('{{ $mode }}')" x-bind:aria-pressed="(theme === '{{ $mode }}').toString()" x-bind:class="theme === '{{ $mode }}' ? 'border-primary bg-primary/10 font-semibold text-primary-dark dark:text-primary' : 'border-control text-body'" class="min-h-11 rounded-console border px-2 text-[0.8125rem] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-dark">{{ __('settings.appearance.'.$mode) }}</button>
                        @endforeach
                    </div>

                    <ul class="flex flex-col">
                        <li><a href="{{ route('settings.edit') }}" class="{{ $sheetLink }}">{{ __('settings.link') }}</a></li>
                        <li><a href="{{ route('problem-report.create') }}" data-report-problem class="{{ $sheetLink }}">Report a problem</a></li>
                        @can('preview-site')
                            <li>
                                <form method="POST" action="{{ route('site-preview.start') }}">
                                    @csrf
                                    <button type="submit" data-preview-site-link class="{{ $sheetLink }} w-full text-left text-body">{{ __('terms.admin_home.view_homepage') }}</button>
                                </form>
                            </li>
                        @endcan
                        <li>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="{{ $sheetLink }} w-full text-left text-body">{{ __('terms.admin_home.log_out') }}</button>
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>
