{{-- "+ Add event" tile on the week board: opens the Add event sheet. $tileClass sets the size per spot (grid end, phone, empty week). --}}
<button type="button" x-data x-on:click="$dispatch('open-sheet', 'add-event')" aria-haspopup="dialog" aria-controls="add-event" data-add-event-tile
    class="{{ $tileClass ?? '' }} flex min-h-11 flex-col items-center justify-center gap-1 rounded-card border border-dashed border-control bg-surface px-4 py-3 text-center transition-colors hover:border-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-signal">
    <span class="text-sm font-semibold text-primary-dark dark:text-primary">{{ __('roster.sheet.tile') }}</span>
    <span class="text-xs text-muted">{{ __('roster.sheet.tile_hint') }}</span>
</button>
