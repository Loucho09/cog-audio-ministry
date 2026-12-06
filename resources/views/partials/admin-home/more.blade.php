{{-- "More" menu, shared by the tablet rail (variant rail) and the phone bottom menu (variant bottom). Same list as the "More" sheet on every other admin page (resources/views/filament/mobile-nav.blade.php): Filament's own navigation, so it always matches the PC sidebar, its groups, badges and permissions; then Settings, Scan gear (admins borrow gear too; More only, design lock), View homepage and Log out. One <ul> (group labels are list rows) so the sheet reads as one list. The sheet is a dialog: focus moves into it on open, Tab and Shift+Tab cycle inside it (trap(), Alpine only), Escape or the backdrop closes it and returns focus to the button. Links are real anchors. --}}
@php
    $id = 'admin-more-'.$variant;
    $trigger = $variant === 'bottom'
        ? 'flex min-h-11 w-full flex-col items-center justify-center gap-1 text-[0.6875rem] text-body focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-dark'
        : 'flex h-[3.875rem] w-[4.75rem] flex-col items-center justify-center gap-1 rounded-console text-[0.6875rem] text-body hover:bg-text/5 hover:text-text focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-dark';
    $sheetLink = 'flex min-h-11 items-center justify-between gap-3 rounded-console px-3 text-[0.9375rem] text-text hover:bg-text/5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-dark';
    $sheetOn = 'bg-primary/10 font-semibold text-primary-dark hover:bg-primary/10 dark:text-primary';
    $groupLabel = 'px-3 pb-1 pt-3 font-mono text-[0.6875rem] uppercase tracking-[0.06em] text-muted';
@endphp
<div class="{{ $variant === 'bottom' ? 'w-full' : '' }}" x-data="{
    open: false,
    trap(e) {
        const items = [...this.$refs.panel.querySelectorAll('a[href], button:not([disabled])')];
        if (! items.length) return;
        const first = items[0], last = items[items.length - 1];
        if (! this.$refs.panel.contains(document.activeElement)) { e.preventDefault(); first.focus(); }
        else if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
        else if (! e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
    },
}" @keydown.escape.window="if (open) { open = false; $refs.trigger.focus() }">
    <button
        type="button"
        x-ref="trigger"
        x-on:click="open = !open; if (open) { $nextTick(() => $refs.panel.querySelector('a[href], button')?.focus()) }"
        x-bind:aria-expanded="open.toString()"
        aria-expanded="false"
        aria-controls="{{ $id }}"
        class="{{ $trigger }}"
    >
        @include('partials.admin-home.icon', ['name' => 'more', 'class' => $variant === 'bottom' ? 'h-[1.375rem] w-[1.375rem]' : 'h-5 w-5'])
        <span>{{ __('terms.admin_home.more') }}</span>
    </button>

    <div id="{{ $id }}" x-show="open" x-cloak role="dialog" aria-modal="true" aria-labelledby="{{ $id }}-title" data-focus-trap x-on:keydown.tab="trap($event)" class="fixed inset-0 z-50 flex items-end justify-center md:items-center">
        <div x-on:click="open = false; $refs.trigger.focus()" class="absolute inset-0 bg-black/40" aria-hidden="true"></div>

        <div x-ref="panel" class="relative flex max-h-[85dvh] w-full max-w-md flex-col rounded-t-console border border-border bg-surface pb-[env(safe-area-inset-bottom)] dark:border-control md:rounded-console">
            <div class="flex items-center justify-between gap-3 border-b border-border px-4 py-2 dark:border-control">
                <h2 id="{{ $id }}-title" class="text-base font-bold text-text">{{ __('terms.admin_home.all_pages') }}</h2>
                <button type="button" x-on:click="open = false; $refs.trigger.focus()" aria-label="{{ __('terms.admin_home.close') }}" class="inline-flex h-11 w-11 items-center justify-center rounded-full text-body hover:bg-text/5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-dark">
                    <x-tabler-icon name="x" class="h-5 w-5" />
                </button>
            </div>

            <ul class="flex flex-col overflow-y-auto px-4 py-3">
                @foreach (filament()->getNavigation() as $group)
                    @php($items = collect($group->getItems())->filter(fn ($item) => $item->isVisible()))
                    @continue($items->isEmpty())
                    @if (filled($group->getLabel()))
                        <li class="{{ $groupLabel }}">{{ $group->getLabel() }}</li>
                    @endif
                    @foreach ($items as $item)
                        <li>
                            <a href="{{ $item->getUrl() }}" @if ($item->isActive()) aria-current="page" @endif class="{{ $sheetLink }} {{ $item->isActive() ? $sheetOn : '' }}">
                                <span>{{ $item->getLabel() }}</span>
                                @if (filled($item->getBadge()))
                                    <span class="font-mono text-[0.6875rem] tracking-[0.06em] text-primary-dark dark:text-primary">{{ $item->getBadge() }}</span>
                                @endif
                            </a>
                        </li>
                    @endforeach
                @endforeach

                <li class="mt-3 border-t border-border pt-3 dark:border-control"><a href="{{ route('settings.edit') }}" class="{{ $sheetLink }}">{{ __('settings.link') }}</a></li>
                <li><a href="{{ route('equipment.scanner') }}" class="{{ $sheetLink }}">{{ __('terms.things.scan_gear') }}</a></li>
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
                        <button type="submit" data-log-out class="{{ $sheetLink }} w-full text-left text-body">{{ __('terms.admin_home.log_out') }}</button>
                    </form>
                </li>
            </ul>
        </div>
    </div>
</div>
