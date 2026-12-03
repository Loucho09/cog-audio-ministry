{{-- "More" menu, shared by the tablet rail (variant rail) and the phone bottom menu (variant bottom). One link list, one sheet, in the Filament sidebar order (pages not on the rail/bottom menu). The sheet is a dialog: focus moves into it on open, Tab and Shift+Tab cycle inside it (trap(), Alpine only), Escape or the backdrop closes it and returns focus to the button. Links are real anchors. Uses $nav (AdminHome::nav()). --}}
@php
    $id = 'admin-more-'.$variant;
    $trigger = $variant === 'bottom'
        ? 'flex min-h-11 w-full flex-col items-center justify-center gap-1 text-[0.6875rem] text-body focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-dark'
        : 'flex h-[3.875rem] w-[4.75rem] flex-col items-center justify-center gap-1 rounded-console text-[0.6875rem] text-body hover:bg-text/5 hover:text-text focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-dark';
    $moreLinks = [
        [__('terms.admin_home.applications'), $nav['links']['applications']],
        [__('terms.admin_home.announcements'), $nav['links']['announcements']],
        [__('terms.admin_home.reports'), $nav['links']['reports']],
        [__('terms.admin_home.gear'), $nav['links']['gear']],
        [__('terms.admin_home.training'), $nav['links']['training']],
        [__('terms.admin_home.admin_panel'), url('/admin')],
        [__('settings.link'), route('settings.edit')],
        // Admins borrow gear too; the old /dashboard gear card is gone (design lock), so Scan gear lives here (More only).
        [__('terms.things.scan_gear'), route('equipment.scanner')],
    ];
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
        x-on:click="open = !open; if (open) { $nextTick(() => $refs.first?.focus()) }"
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

        <div x-ref="panel" class="relative w-full max-w-md rounded-t-console border border-border bg-surface dark:border-control p-4 pb-[calc(1rem+env(safe-area-inset-bottom))] md:rounded-console">
            <div class="flex items-center justify-between gap-3">
                <h2 id="{{ $id }}-title" class="text-base font-bold text-text">{{ __('terms.admin_home.more_pages') }}</h2>
                <button type="button" x-on:click="open = false; $refs.trigger.focus()" aria-label="{{ __('terms.admin_home.close') }}" class="inline-flex h-11 w-11 items-center justify-center rounded-full text-body hover:bg-text/5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-dark">
                    <x-tabler-icon name="x" class="h-5 w-5" />
                </button>
            </div>

            <ul class="mt-2 flex flex-col">
                @foreach ($moreLinks as [$label, $href])
                    <li>
                        <a href="{{ $href }}" @if ($loop->first) x-ref="first" @endif class="flex min-h-11 items-center rounded-console px-3 text-[0.9375rem] font-medium text-text hover:bg-text/5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-dark">{{ $label }}</a>
                    </li>
                @endforeach
                @can('preview-site')
                    <li>
                        <a href="{{ route('site-preview.start') }}" data-preview-site-link class="flex min-h-11 items-center rounded-console px-3 text-[0.9375rem] text-body hover:bg-text/5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-dark">{{ __('terms.admin_home.view_homepage') }}</a>
                    </li>
                @endcan
                <li>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" data-log-out class="flex min-h-11 w-full items-center rounded-console px-3 text-left text-[0.9375rem] text-body hover:bg-text/5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-dark">{{ __('terms.admin_home.log_out') }}</button>
                    </form>
                </li>
            </ul>
        </div>
    </div>
</div>
