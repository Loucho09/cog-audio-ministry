{{-- The one shared "seat" sheet. A filled seat (x-seat-chip, openable) dispatches seat-open with itself;
     the sheet reads its data attributes (name, guest, spot, line, told), opens, and returns focus to it on close.
     Remove and Change person are DELETE forms to roster.seats.destroy (Change person adds then=change: the board comes back
     with the picker open on the same seat). Rules (who may, started events, the "you're off" message) live in WeekBoard::removeSeat.
     Roster export S4: bare x-sheet with the roster look. Needs $weekHidden from the board. --}}
@php
    $seatUrl = route('roster.seats.destroy', 0);
@endphp

<x-sheet id="seat" bare size="m" :title="__('roster.seat.remove')" x-on:seat-open.window="show($event.detail)">
    <div data-seat-sheet x-data="{ id: '', name: '', guest: '', spot: '', line: '', told: false, url: @js($seatUrl) }"
        x-on:seat-open.window="const d = $event.detail.dataset; id = d.seatOpen; name = d.name; guest = d.guest; spot = d.spot; line = d.line; told = d.told === '1'"
        class="flex min-h-0 flex-1 flex-col">
        <span class="rx-grab" aria-hidden="true"></span>
        <header class="rx-mh">
            <div class="rx-mh-l">
                <span class="rx-av h-[46px] w-[46px]" aria-hidden="true" x-text="name.split(/\s+/).filter(Boolean).slice(0, 2).map(w => w[0]).join('').toUpperCase()"></span>
                <div class="min-w-0">
                    <h2 id="seat-title"><span x-text="name"></span> <span x-show="guest" x-text="'(' + guest + ')'" class="rx-mono"></span></h2>
                    <p id="seat-spot" tabindex="-1" autofocus x-text="spot" class="rx-mh-sub is-accent focus:outline-none"></p>
                </div>
            </div>
            <button type="button" class="rx-x" x-on:click="hide()" aria-label="{{ __('terms.sheet.close') }}"><x-tabler-icon name="x" class="h-[18px] w-[18px]" /></button>
        </header>
        <div class="rx-mb" data-sheet-body>
            <p x-text="line"></p>
            <p x-show="told" x-cloak class="rx-hint">{{ __('roster.seat.off_note') }}</p>

            <div class="grid grid-cols-2 gap-3">
                <form method="POST" x-bind:action="url.replace(/\/0$/, '/' + id)" data-submit-guard data-seat-remove>
                    @csrf
                    @method('DELETE')
                    @foreach ($weekHidden as $name => $value) <input type="hidden" name="{{ $name }}" value="{{ $value }}"> @endforeach
                    <button type="submit" class="rx-btn rx-btn-full">{{ __('roster.seat.remove') }}</button>
                </form>
                <form method="POST" x-bind:action="url.replace(/\/0$/, '/' + id)" data-submit-guard data-seat-change>
                    @csrf
                    @method('DELETE')
                    @foreach ($weekHidden as $name => $value) <input type="hidden" name="{{ $name }}" value="{{ $value }}"> @endforeach
                    <input type="hidden" name="then" value="change">
                    <button type="submit" class="rx-btn rx-btn-primary rx-btn-full">{{ __('roster.seat.change') }}</button>
                </form>
            </div>
        </div>
    </div>
</x-sheet>
