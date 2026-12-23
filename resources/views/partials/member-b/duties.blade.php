{{-- "My upcoming duties": every duty that is coming up, as cards. Tabs: Upcoming (all) / This week (next 7 days, App\Support\MemberHome::week)
     filter the cards in the browser (Alpine, no extra queries; without JavaScript every card shows), Branches jumps to Upcoming services.
     Groups: "Needs your reply" (Yes / I can't on each card), then "Coming up" (answered, with cover request and cover form); declined ones at the end.
     Shown on My schedule (route member.page, duties); the Duties menu item opens that page. $duties, $needsReply, $nextDuty, $upcomingDuties, $declinedDuties, $coverPeople. --}}
@php
    $listed = $needsReply->concat($upcomingDuties);
    $answerUrl = fn ($duty) => ! $needsReply->contains('id', $duty->id) ? null : route('dashboard').($duty->id === $nextDuty?->id ? '#next-duty-heading' : '#todo-heading');
    $weekIds = isset($home) ? $home->week->pluck('id') : collect();
    $groups = array_filter([
        'reply' => $needsReply,
        'later' => $upcomingDuties,
    ], fn ($group) => $group->isNotEmpty());
    $limit = 5;
@endphp
<section data-reveal aria-labelledby="duties-heading" class="mh-plain" x-data="{ tab: 'all' }">
    {{-- Said once for screen readers; the page title and the tabs show the same to the eye. --}}
    <div class="sr-only">
        <h2 id="duties-heading">{{ __('My upcoming duties') }}</h2>
        @if ($listed->isNotEmpty())
            {{-- The duties of the next 7 days are counted here, so they are not listed a second time in a "This week" card. --}}
            <span data-duties-count>{{ trans_choice('terms.home.duties_count', $listed->count(), ['count' => $listed->count()]) }}@if ($weekIds->isNotEmpty()) · <span data-week-count>{{ trans_choice('terms.home.week_count', $weekIds->count(), ['count' => $weekIds->count()]) }}</span>@endif</span>
        @endif
    </div>

    @if ($listed->isNotEmpty())
        <div role="group" aria-label="{{ __('terms.home.duty_tabs') }}" class="mh-tabs" data-duty-tabs>
            <button type="button" x-on:click="tab = 'all'" x-bind:aria-pressed="(tab === 'all').toString()" aria-pressed="true">{{ __('terms.home.tab_upcoming') }} · {{ $listed->count() }}</button>
            <button type="button" x-on:click="tab = 'week'" x-bind:aria-pressed="(tab === 'week').toString()" aria-pressed="false">{{ __('terms.home.tab_week') }} · {{ $listed->whereIn('id', $weekIds)->count() }}</button>
            <a href="#services-heading">{{ __('terms.home.tab_branches') }}</a>
        </div>
    @endif

    @if ($duties->isEmpty())
        <p class="ov-empty mh-empty-card">{{ __('No duties yet. Your branch admin will assign you.') }}</p>
    @else
        @if ($listed->isEmpty())
            <p class="ov-empty mh-empty-card">{{ __('Duties you accept will show up here.') }}</p>
        @else
            @foreach ($groups as $key => $group)
                @php
                    $inWeek = $group->whereIn('id', $weekIds)->count();
                @endphp
                <div class="ov-card" data-duty-group="{{ $key }}" @if ($inWeek === 0) x-show="tab === 'all'" @endif>
                <h3 class="ov-title">{{ __('terms.home.group_'.$key) }} <span class="mh-count"><span x-show="tab === 'all'">{{ $group->count() }}</span><span x-show="tab === 'week'" x-cloak>{{ $inWeek }}</span></span></h3>
                <ul class="mh-duty-list">
                    @foreach ($key === 'reply' ? $group : $group->take($limit) as $duty)
                        <li @unless ($weekIds->contains($duty->id)) x-show="tab === 'all'" @endunless><x-duty-row :duty="$duty" :cover-people="$coverPeople[$duty->id] ?? null" :answer-url="$answerUrl($duty)" /></li>
                    @endforeach
                </ul>
                @if ($key === 'later' && $group->count() > $limit)
                    <details class="mh-more">
                        <summary class="ov-link"><span data-closed>{{ __('Show all (:count)', ['count' => $group->count()]) }}</span><span data-open>{{ __('Show fewer') }}</span></summary>
                        <ul class="mh-duty-list">
                            @foreach ($group->slice($limit) as $duty)
                                <li @unless ($weekIds->contains($duty->id)) x-show="tab === 'all'" @endunless><x-duty-row :duty="$duty" :cover-people="$coverPeople[$duty->id] ?? null" :answer-url="$answerUrl($duty)" /></li>
                            @endforeach
                        </ul>
                    </details>
                @endif
                </div>
            @endforeach
        @endif

        @if ($declinedDuties->isNotEmpty())
            <details class="mh-more">
                <summary class="ov-link">{{ __('Declined (:count)', ['count' => $declinedDuties->count()]) }}</summary>
                <ul class="mh-duty-list">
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
