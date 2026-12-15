@props([
    // Page title, shown in the phone top bar (null = ministry name).
    'title' => null,
    // False when the page prints the notification bell itself (member home).
    'bell' => true,
])
{{-- App shell "V14 mix" (brain/Decisions/app-redesign-v14-mix.md) for every page on layouts/app.
     Phone (<640): slim top bar (logo, page title, bell, avatar) + fixed bottom tabs (x-bottom-tabs).
     Tablet (640-1023): top bar + 64px icon rail (x-icon-rail, labels in tooltips).
     PC (1024+): top bar with the centered pill nav (x-pill-nav) + the icon rail.
     The page list is built once here; the three navs only render it. Admin links follow User::canAccessPanel(). --}}
@php
    $user = auth()->user();
    try {
        $panel = \Filament\Facades\Filament::getPanel('admin');
        $canSeePanel = $user->canAccessPanel($panel);
    } catch (\Throwable) {
        $panel = null;
        $canSeePanel = false;
    }

    $items = [
        'dashboard' => ['label' => __('terms.shell.dashboard'), 'href' => route('dashboard'), 'icon' => 'home', 'active' => request()->routeIs('dashboard')],
        'duties' => ['label' => __('terms.shell.duties'), 'href' => route('member.page', 'duties').'#duties-heading', 'icon' => 'calendar', 'active' => false],
        'scan' => ['label' => __('terms.things.scan_gear'), 'href' => route('equipment.scanner'), 'icon' => 'qrcode', 'active' => request()->routeIs('equipment.scanner')],
        'notifications' => ['label' => __('terms.shell.notifications'), 'href' => route('notifications.index'), 'icon' => 'bell', 'active' => request()->routeIs('notifications.*')],
        'profile' => ['label' => __('terms.shell.profile'), 'href' => route('profile.edit'), 'icon' => 'user', 'active' => request()->routeIs('profile.*')],
    ];
    if ($canSeePanel) {
        $items['roster'] = ['label' => __('terms.board.week_board'), 'href' => route('roster.board'), 'icon' => 'layout-columns', 'active' => request()->routeIs('roster.*')];
        $items['admin'] = ['label' => __('terms.shell.admin'), 'href' => $panel->getUrl(), 'icon' => 'shield', 'active' => false];
    }

    $words = preg_split('/\s+/', trim($user->name)) ?: [];
    $initials = mb_strtoupper(mb_substr($words[0] ?? '', 0, 1).(count($words) > 1 ? mb_substr(end($words), 0, 1) : ''));
    $branchName = $user->branch?->name;
    $menuLink = 'flex min-h-11 items-center gap-3 rounded-full px-4 text-base text-text transition-colors duration-fast hover:bg-text/5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-dark sm:text-sm';
    $pill = 'sm:rounded-full sm:border sm:border-border sm:bg-surface sm:shadow-card';
@endphp

<header data-member-navbar class="sticky top-0 z-header w-full bg-background">
    <div class="flex h-16 items-center gap-2 px-3 sm:gap-3 sm:px-4 lg:px-5">

        {{-- Logo pill: links to the user's own home (dashboard or /admin), never `/` (App\Support\HomeRedirect). --}}
        <a
            href="{{ \App\Support\HomeRedirect::url($user) }}"
            data-brand-link
            class="flex min-h-11 min-w-11 shrink-0 items-center justify-center gap-2 rounded-full transition-opacity duration-fast hover:opacity-80 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-dark sm:py-1 sm:pl-1 sm:pr-4 {{ $pill }} lg:pr-1 xl:pr-4"
        >
            <x-site.logo class="h-9 w-9" />
            {{-- Name: screen-reader only on phone and at lg (room for the pill nav), visible on tablet and xl. --}}
            <span class="sr-only leading-tight sm:not-sr-only lg:sr-only xl:not-sr-only">
                <span class="block text-sm font-bold tracking-tight text-text">{{ config('ministry.name') }}</span>
                <span class="block font-mono text-[0.6875rem] uppercase tracking-[0.06em] text-muted">{{ config('ministry.subheader') }}</span>
            </span>
        </a>

        {{-- Phone: page title --}}
        <p class="min-w-0 flex-1 truncate text-base font-semibold text-text sm:hidden">{{ $title ?? config('ministry.name') }}</p>

        {{-- PC: centered pill nav --}}
        <div class="hidden min-w-0 flex-1 justify-center lg:flex">
            <x-pill-nav :items="$items" />
        </div>

        <div class="ml-auto flex shrink-0 items-center gap-1 sm:gap-2">
            @if ($bell)
                <div class="{{ $pill }} sm:p-0.5">
                    <x-notification-bell />
                </div>
            @endif

            {{-- User chip + menu. Phone: bottom sheet. Tablet/PC: dropdown under the chip. --}}
            <div
                x-data="{ open: false }"
                @keydown.escape.window="if (open) { open = false; $refs.chip.focus() }"
                class="sm:relative"
            >
                <button
                    type="button"
                    x-ref="chip"
                    data-user-menu-button
                    @click="open = !open"
                    :aria-expanded="open.toString()"
                    aria-expanded="false"
                    aria-haspopup="true"
                    aria-controls="user-menu"
                    aria-label="{{ __('terms.shell.account_menu', ['name' => $user->name]) }}"
                    class="flex min-h-11 items-center gap-2 rounded-full transition-colors duration-fast hover:bg-text/5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-dark sm:p-1 md:pr-3 {{ $pill }}"
                >
                    <span aria-hidden="true" class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-text font-mono text-sm font-semibold text-background sm:h-9 sm:w-9">{{ $initials }}</span>
                    <span class="hidden min-w-0 max-w-[10rem] text-left leading-tight md:block lg:hidden xl:block">
                        <span class="block truncate text-sm font-semibold text-text">{{ $user->name }}</span>
                        @if ($branchName)
                            <span class="block truncate font-mono text-[0.6875rem] uppercase tracking-[0.06em] text-muted">{{ $branchName }}</span>
                        @endif
                    </span>
                    <x-tabler-icon name="chevron-down" class="hidden h-4 w-4 text-muted md:block lg:hidden xl:block" />
                </button>

                {{-- Phone backdrop --}}
                <div x-show="open" x-cloak @click="open = false" class="fixed inset-0 z-menu-backdrop bg-scrim sm:hidden" aria-hidden="true"></div>

                <div
                    id="user-menu"
                    x-show="open"
                    x-cloak
                    @click.outside="if (! $refs.chip.contains($event.target)) open = false"
                    x-transition:enter="motion-safe:transition motion-safe:duration-base motion-safe:ease-out-soft"
                    x-transition:enter-start="opacity-0 motion-safe:translate-y-4 sm:motion-safe:-translate-y-1"
                    x-transition:enter-end="opacity-100 translate-y-0"
                    class="fixed inset-x-0 bottom-0 z-modal rounded-t-card border border-border bg-surface p-3 pb-[calc(0.75rem+env(safe-area-inset-bottom))] shadow-lift sm:absolute sm:inset-x-auto sm:bottom-auto sm:right-0 sm:top-full sm:mt-2 sm:w-72 sm:rounded-card sm:pb-3"
                >
                    <div class="mb-2 flex items-center gap-3 px-3 py-2">
                        <span aria-hidden="true" class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-text font-mono text-sm font-semibold text-background">{{ $initials }}</span>
                        <div class="min-w-0">
                            <p class="truncate font-semibold text-text">{{ $user->name }}</p>
                            <p class="truncate text-sm text-body">{{ $user->email }}</p>
                        </div>
                    </div>
                    <ul class="flex flex-col gap-0.5 border-t border-border pt-2">
                        <li>
                            <a href="{{ route('profile.edit') }}" @if (request()->routeIs('profile.*')) aria-current="page" @endif class="{{ $menuLink }}">
                                <x-tabler-icon name="user" class="h-5 w-5 text-muted" />{{ __('Profile') }}
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('settings.edit') }}" @if (request()->routeIs('settings.*')) aria-current="page" @endif data-settings-link class="{{ $menuLink }}">
                                <x-tabler-icon name="adjustments-horizontal" class="h-5 w-5 text-muted" />{{ __('settings.link') }}
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('password.change') }}" @if (request()->routeIs('password.change')) aria-current="page" @endif class="{{ $menuLink }}">
                                <x-tabler-icon name="lock" class="h-5 w-5 text-muted" />{{ __('Change password') }}
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('problem-report.create', ['from' => request()->getRequestUri()]) }}" data-report-problem class="{{ $menuLink }}">
                                <x-tabler-icon name="alert-circle" class="h-5 w-5 text-muted" />Report a problem
                            </a>
                        </li>
                        {{-- Phone only: the rail (with the theme toggle) is hidden below 640px. --}}
                        <li class="flex min-h-11 items-center justify-between gap-3 pl-4 sm:hidden">
                            <span class="text-base text-text" aria-hidden="true">{{ __('terms.shell.theme') }}</span>
                            <x-site.theme-toggle x-on:theme-change.window="dark = $event.detail.dark" />
                        </li>
                        <li class="mt-1 border-t border-border pt-1">
                            <form method="POST" action="{{ route('logout') }}" data-submit-guard>
                                @csrf
                                <button type="submit" class="group w-full text-left disabled:cursor-wait disabled:opacity-70 {{ $menuLink }}">
                                    <x-tabler-icon name="logout" class="h-5 w-5 text-muted" />
                                    <x-loading-label :loading-text="__('Logging out…')">{{ __('Log out') }}</x-loading-label>
                                </button>
                            </form>
                        </li>
                    </ul>
                    <button type="button" @click="open = false; $refs.chip.focus()" class="mt-2 flex min-h-11 w-full items-center justify-center rounded-full border border-border text-base font-medium text-text hover:bg-text/5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-dark sm:hidden">{{ __('terms.shell.close_menu') }}</button>
                </div>
            </div>
        </div>
    </div>
</header>

<x-icon-rail :items="$items" />

<div class="flex flex-1 flex-col pb-[calc(6rem+env(safe-area-inset-bottom))] sm:pb-0 sm:pl-16">
    {{ $slot }}
</div>

<x-bottom-tabs :items="$items" :admin="$canSeePanel" />
