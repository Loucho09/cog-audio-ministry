{{-- "My upcoming duties": every duty that is coming up with its status. Duties to answer first (their button goes to the card with Yes / I can't on the member home),
     then the answered ones with their cover request and cover form; declined ones at the end.
     Shown on My schedule (route member.page, duties); the Duties menu item opens that page. $duties, $needsReply, $nextDuty, $upcomingDuties, $declinedDuties, $coverPeople. --}}
@php
    $listed = $needsReply->concat($upcomingDuties);
    $answerUrl = fn ($duty) => ! $needsReply->contains('id', $duty->id) ? null : route('dashboard').($duty->id === $nextDuty?->id ? '#next-duty-heading' : '#todo-heading');
    $limit = 5;
@endphp
<section data-reveal aria-labelledby="duties-heading" class="ov-card">
    <div class="ov-card-head">
        <h2 id="duties-heading" class="ov-title">{{ __('My upcoming duties') }}</h2>
        @if ($listed->isNotEmpty())
            {{-- The duties of the next 7 days are counted here, so they are not listed a second time in a "This week" card. --}}
            <span class="ov-note mh-nowrap" data-duties-count>{{ trans_choice('terms.home.duties_count', $listed->count(), ['count' => $listed->count()]) }}@if (isset($home) && $home->week->isNotEmpty()) · <span data-week-count>{{ trans_choice('terms.home.week_count', $home->week->count(), ['count' => $home->week->count()]) }}</span>@endif</span>
        @endif
    </div>

    @if ($duties->isEmpty())
        <p class="ov-empty">{{ __('No duties yet. Your branch admin will assign you.') }}</p>
    @else
        @if ($listed->isEmpty())
            <p class="ov-empty">{{ __('Duties you accept will show up here.') }}</p>
        @else
            <div class="mh-duty-cols" aria-hidden="true">
                <span>{{ __('terms.things.service') }}</span>
                <span>{{ __('terms.home.col_role') }}</span>
                <span>{{ __('terms.home.col_time') }}</span>
                <span>{{ __('terms.gear.status') }}</span>
            </div>
            <ul class="ov-rows ov-rows-lined mh-rows">
                @foreach ($listed->take($limit) as $duty)
                    <li><x-duty-row :duty="$duty" :cover-people="$coverPeople[$duty->id] ?? null" :answer-url="$answerUrl($duty)" /></li>
                @endforeach
            </ul>
            @if ($listed->count() > $limit)
                <details class="mh-more">
                    <summary class="ov-link"><span data-closed>{{ __('Show all (:count)', ['count' => $listed->count()]) }}</span><span data-open>{{ __('Show fewer') }}</span></summary>
                    <ul class="ov-rows ov-rows-lined mh-rows">
                        @foreach ($listed->slice($limit) as $duty)
                            <li><x-duty-row :duty="$duty" :cover-people="$coverPeople[$duty->id] ?? null" :answer-url="$answerUrl($duty)" /></li>
                        @endforeach
                    </ul>
                </details>
            @endif
        @endif

        @if ($declinedDuties->isNotEmpty())
            <details class="mh-more">
                <summary class="ov-link">{{ __('Declined (:count)', ['count' => $declinedDuties->count()]) }}</summary>
                <ul class="ov-rows ov-rows-lined mh-rows">
                    @foreach ($declinedDuties as $duty)
                        <li><x-duty-row :duty="$duty" /></li>
                    @endforeach
                </ul>
            </details>
        @endif
    @endif

    {{-- "My duties" calendar link (App\Support\DutyCalendar). The token is made the first time this opens. --}}
    @php $calendarUser = auth()->user(); @endphp
    <details class="mh-more" data-duty-calendar
        x-data="{ copied: false, async copy() { try { await navigator.clipboard.writeText(@js(\App\Support\DutyCalendar::url($calendarUser))); this.copied = true; setTimeout(() => this.copied = false, 2500); } catch (e) {} } }">
        <summary class="ov-link">{{ __('roster.calendar.title') }}</summary>
        <p class="ov-note mt-2">{{ __('roster.calendar.note') }}</p>
        <div class="mh-actions mt-3 flex flex-wrap gap-2">
            <a class="ov-btn ov-btn-main" href="{{ \App\Support\DutyCalendar::webcalUrl($calendarUser) }}" data-calendar-phone>{{ __('roster.calendar.phone') }}</a>
            <a class="ov-btn" href="{{ \App\Support\DutyCalendar::googleUrl($calendarUser) }}" target="_blank" rel="noopener noreferrer" data-calendar-google>{{ __('roster.calendar.google') }}</a>
            <button type="button" class="ov-btn" @click="copy()"><span x-show="!copied">{{ __('roster.calendar.copy') }}</span><span x-show="copied" x-cloak>{{ __('roster.calendar.copied') }}</span></button>
        </div>
        <p class="ov-note mt-3">{{ __('roster.calendar.private') }}</p>
        <form method="POST" action="{{ route('duties.calendar.reset') }}" class="mt-2" onsubmit="return confirm(@js(__('roster.calendar.reset_confirm')))">
            @csrf
            <button type="submit" class="ov-link" data-calendar-reset>{{ __('roster.calendar.reset') }}</button>
        </form>
    </details>
</section>
