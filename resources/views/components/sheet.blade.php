{{--
    V14 sheet (app pages only): bottom sheet on phones (<640), centered dialog on tablet and PC.
    Alpine data "sheet" lives in resources/js/sheet.js: focus moves in, Tab stays inside, Escape or the backdrop closes it,
    focus returns to the trigger, page scroll is locked and the rest of the page is inert while open.
    The dialog is teleported to <body> so a parent transform (card hover lift) never traps it. Put a whole form inside
    the slot when it posts; fields in the sheet do not belong to a form outside it.

    Props: id (required, unique on the page), title (required, the dialog's name).
    bare (optional, roster board): no built-in header or body; the slot draws them and must hold an element with id "<id>-title".
    The panel then gets the roster look (.roster-ui .rx-modal, resources/css/roster.css); size = m | l | xl.
    Slots: trigger (optional; a button with x-on:click="show($el)"), default (body), footer (optional, sticky bottom action).
    Open from anywhere else: $dispatch('open-sheet', 'the-id'). Close: $dispatch('close-sheet', 'the-id'), or '*' for every sheet (admin guides).

    Example (plain text so this comment is not ended early):
        x-sheet id="filters" title="Filters"
            x-slot:trigger  button type="button" x-on:click="show($el)" aria-haspopup="dialog" aria-controls="filters"
            ...body...
--}}
@props([
    'id',
    'title',
    'bare' => false,
    'size' => 'l',
])

<div
    x-data="sheet(@js($id))"
    x-on:keydown.escape.window="hide()"
    x-on:open-sheet.window="if ($event.detail === @js($id)) show()"
    x-on:close-sheet.window="if ($event.detail === @js($id) || $event.detail === '*') hide()"
    data-sheet-root
    {{ $attributes }}
>
    {{ $trigger ?? '' }}

    <template x-teleport="body">
        <div
            x-show="open"
            x-cloak
            style="display: none"
            data-sheet="{{ $id }}"
            class="fixed inset-0 z-modal flex items-end justify-center font-sans sm:items-center sm:p-6"
        >
            <div
                x-show="open"
                x-transition:enter="motion-safe:transition-opacity motion-safe:duration-base motion-safe:ease-out-soft"
                x-transition:enter-start="opacity-0"
                x-transition:enter-end="opacity-100"
                x-on:click="settling || hide()"
                class="absolute inset-0 bg-scrim"
                aria-hidden="true"
            ></div>

            <div
                id="{{ $id }}"
                role="dialog"
                aria-modal="true"
                aria-labelledby="{{ $id }}-title"
                tabindex="-1"
                x-show="open"
                x-on:keydown.tab="trap($event)"
                x-bind:class="settling && 'pointer-events-none'"
                x-transition:enter="motion-safe:transition motion-safe:duration-base motion-safe:ease-out-soft"
                x-transition:enter-start="motion-safe:translate-y-full sm:motion-safe:translate-y-4 sm:opacity-0"
                x-transition:enter-end="translate-y-0 sm:opacity-100"
                @if ($bare)
                class="roster-ui rx-modal is-{{ $size }}"
                @else
                class="relative flex max-h-[85dvh] w-full flex-col rounded-t-card border border-border bg-surface pb-[env(safe-area-inset-bottom)] text-text shadow-lift focus:outline-none sm:max-h-[calc(100dvh-3rem)] sm:max-w-lg sm:rounded-card sm:pb-0"
                @endif
            >
                @if ($bare)
                    {{ $slot }}
                @else
                {{-- Grab handle: phone only, decorative --}}
                <span aria-hidden="true" class="mx-auto mt-2 block h-1 w-10 rounded-full bg-text/15 sm:hidden"></span>

                <div class="flex items-center justify-between gap-3 border-b border-border px-4 py-2 sm:px-6">
                    <h2 id="{{ $id }}-title" class="text-base font-bold text-text">{{ $title }}</h2>
                    <button
                        type="button"
                        x-on:click="hide()"
                        aria-label="{{ __('terms.sheet.close') }}"
                        class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-full text-body transition-colors duration-fast hover:bg-text/5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-dark"
                    >
                        <x-tabler-icon name="x" class="h-5 w-5" />
                    </button>
                </div>

                <div data-sheet-body class="min-h-0 flex-1 overflow-y-auto px-4 py-4 sm:px-6">
                    {{ $slot }}
                </div>

                @isset($footer)
                    <div class="border-t border-border px-4 py-3 sm:px-6">
                        {{ $footer }}
                    </div>
                @endisset
                @endif
            </div>
        </div>
    </template>
</div>
