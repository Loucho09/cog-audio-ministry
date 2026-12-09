{{-- Simple roster slice E: the one shared "seat" sheet. A filled seat (x-seat-chip, openable) dispatches seat-open with itself;
     the sheet reads its data attributes (name, guest, spot, line, told), opens, and returns focus to it on close.
     Remove and Change person are DELETE forms to roster.seats.destroy (Change person adds then=change: the board comes back
     with the picker open on the same seat). Rules (who may, started events, the "you're off" message) live in WeekBoard::removeSeat.
     Needs $weekHidden from the board. --}}
@php
    $seatUrl = route('roster.seats.destroy', 0);
    $title = new \Illuminate\Support\HtmlString(
        '<span x-data="{ n: \'\', g: \'\' }" x-on:seat-open.window="n = $event.detail.dataset.name; g = $event.detail.dataset.guest">'
        .'<span x-text="n"></span> <span x-show="g" x-text="\'(\' + g + \')\'" class="font-mono text-xs font-normal uppercase tracking-[0.08em] text-muted"></span></span>'
    );
@endphp

<x-sheet id="seat" :title="$title" x-on:seat-open.window="show($event.detail)">
    <div data-seat-sheet x-data="{ id: '', spot: '', line: '', told: false, url: @js($seatUrl) }"
        x-on:seat-open.window="id = $event.detail.dataset.seatOpen; spot = $event.detail.dataset.spot; line = $event.detail.dataset.line; told = $event.detail.dataset.told === '1'">
        <p id="seat-spot" tabindex="-1" autofocus x-text="spot" class="t-label text-muted focus:outline-none"></p>
        <p class="mt-2 text-sm text-text" x-text="line"></p>
        <p x-show="told" x-cloak class="mt-2 text-sm text-muted">{{ __('roster.seat.off_note') }}</p>

        <div class="mt-5 grid grid-cols-2 gap-3">
            <form method="POST" x-bind:action="url.replace(/\/0$/, '/' + id)" data-submit-guard data-seat-remove>
                @csrf
                @method('DELETE')
                @foreach ($weekHidden as $name => $value) <input type="hidden" name="{{ $name }}" value="{{ $value }}"> @endforeach
                <button type="submit" class="inline-flex min-h-11 w-full items-center justify-center rounded-full border border-control bg-transparent px-4 py-2 text-sm font-semibold text-text transition-colors hover:border-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-signal focus-visible:ring-offset-2 focus-visible:ring-offset-background">{{ __('roster.seat.remove') }}</button>
            </form>
            <form method="POST" x-bind:action="url.replace(/\/0$/, '/' + id)" data-submit-guard data-seat-change>
                @csrf
                @method('DELETE')
                @foreach ($weekHidden as $name => $value) <input type="hidden" name="{{ $name }}" value="{{ $value }}"> @endforeach
                <input type="hidden" name="then" value="change">
                <button type="submit" class="inline-flex min-h-11 w-full items-center justify-center rounded-full border border-primary-dark bg-primary-dark px-4 py-2 text-sm font-semibold text-white transition-colors hover:brightness-110 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-signal focus-visible:ring-offset-2 focus-visible:ring-offset-background">{{ __('roster.seat.change') }}</button>
            </form>
        </div>
    </div>
</x-sheet>
