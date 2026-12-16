{{-- "Create this month's services" on the week board (was a button on the old Events page): the branch's weekly services become
     events for the dates picked (EventGenerator skips dates already there; up to 3 months), then the regular volunteers fill in.
     Posts to roster.month. Opened by any button that dispatches open-sheet with "create-month" (empty week, the board header).
     Needs: $week, $weekHidden. --}}
@php
    $tz = config('app.timezone');
    $today = now($tz)->toDateString();
    $reopenMonth = (bool) old('create_month');
@endphp
<x-sheet id="create-month" bare size="m" :title="__('terms.board.create_month')" data-month-sheet
    :x-init="$reopenMonth ? '$nextTick(() => show())' : null">
    <form method="POST" action="{{ route('roster.month') }}" data-submit-guard data-month-form class="flex min-h-0 flex-1 flex-col">
        @csrf
        <input type="hidden" name="create_month" value="1">
        @foreach ($weekHidden as $name => $value) <input type="hidden" name="{{ $name }}" value="{{ $value }}"> @endforeach

        <span class="rx-grab" aria-hidden="true"></span>
        <header class="rx-mh">
            <div class="rx-mh-l">
                <span class="rx-mh-icon" aria-hidden="true"><x-tabler-icon name="calendar-plus" class="h-5 w-5" /></span>
                <div class="min-w-0">
                    <h2 id="create-month-title">{{ __('terms.board.create_month') }}</h2>
                    <p class="rx-mh-sub">{{ __('roster.month.sub') }}</p>
                </div>
            </div>
            <button type="button" class="rx-x" x-on:click="hide()" aria-label="{{ __('terms.sheet.close') }}"><x-tabler-icon name="x" class="h-[18px] w-[18px]" /></button>
        </header>

        <div class="rx-mb" data-sheet-body>
            <div class="rx-two">
                <div>
                    <label for="month-from" class="rx-hint">{{ __('roster.month.from') }}</label>
                    <div class="rx-field mt-1">
                        <x-tabler-icon name="calendar" class="h-[18px] w-[18px]" />
                        <input id="month-from" name="from" type="date" required min="{{ $today }}" value="{{ old('from', $today) }}"
                            @if ($reopenMonth && $errors->has('from')) aria-invalid="true" @endif class="rx-input">
                    </div>
                </div>
                <div>
                    <label for="month-to" class="rx-hint">{{ __('roster.month.to') }}</label>
                    <div class="rx-field mt-1">
                        <x-tabler-icon name="calendar" class="h-[18px] w-[18px]" />
                        <input id="month-to" name="to" type="date" required min="{{ $today }}" value="{{ old('to', now($tz)->endOfMonth()->toDateString()) }}"
                            @if ($reopenMonth && $errors->has('to')) aria-invalid="true" @endif class="rx-input">
                    </div>
                </div>
            </div>
            @if ($reopenMonth && ($errors->has('from') || $errors->has('to')))
                <p class="rx-error" role="alert">{{ $errors->first('from') ?: $errors->first('to') }}</p>
            @endif

            <label class="rx-check" for="month-tell">
                <input type="hidden" name="tell_regulars" value="0">
                <input id="month-tell" type="checkbox" name="tell_regulars" value="1" @checked(! $reopenMonth || old('tell_regulars'))>
                <span><b>{{ __('roster.regulars.tell_dates') }}</b><small class="rx-hint block">{{ __('roster.regulars.tell_dates_hint') }}</small></span>
            </label>
        </div>

        <footer class="rx-mf">
            <span></span>
            <button type="submit" class="rx-btn rx-btn-primary rx-btn-lg shrink-0" data-month-submit>
                <x-tabler-icon name="calendar-plus" class="h-4 w-4" />{{ __('roster.month.submit') }}
            </button>
        </footer>
    </form>
</x-sheet>
