{{-- "Upcoming services" (My schedule) and "Services this week" (member home, $onHome): the next week of every branch, the member's own branch
     first. First 3 rows, the rest behind "Show all". "You" marks a service the member serves (one of $duties at that branch and time):
     orange while it waits for an answer, green once accepted. $serviceGroups, $duties. --}}
@php
    $onHome ??= false;
    $mine = collect($duties ?? [])->reject(fn ($duty) => $duty->status === \App\Enums\DutyStatus::Declined)
        ->mapWithKeys(fn ($duty) => [$duty->event->branch_id.'@'.$duty->event->starts_at->getTimestamp() => $duty->status]);
    $rows = collect($serviceGroups)->flatMap(fn ($group) => collect($group['occurrences'])->map(fn ($item) => $item + [
        'branch' => $group['branch'], 'is_own' => $group['is_own'],
        'mine' => $mine->get($group['branch']->id.'@'.$item['starts_at']->getTimestamp()),
    ]));
    $heading = $onHome ? 'home-services-heading' : 'services-heading';
@endphp
<section data-reveal aria-labelledby="{{ $heading }}" @class(['ov-card', 'mh-services-card' => $onHome])>
    <div class="ov-card-head">
        <h2 id="{{ $heading }}" class="ov-title">{{ $onHome ? __('terms.home.services_week') : __('Upcoming services') }}</h2>
        @if ($onHome)
            <a href="{{ route('member.page', 'duties') }}#services-heading" class="ov-link">{{ __('terms.home.all_branches') }}</a>
        @endif
    </div>

    @if ($rows->isEmpty())
        <p class="ov-empty">{{ __('No upcoming services are scheduled yet.') }}</p>
    @else
        <ul class="ov-rows ov-rows-lined mh-rows">
            @foreach ($rows->take(3) as $item)
                @include('partials.dashboard-service-row', ['item' => $item])
            @endforeach
        </ul>
        @if ($rows->count() > 3)
            <details class="mh-more">
                <summary class="ov-link"><span data-closed>{{ __('Show all (:count)', ['count' => $rows->count()]) }}</span><span data-open>{{ __('Show fewer') }}</span></summary>
                <ul class="ov-rows ov-rows-lined mh-rows">
                    @foreach ($rows->slice(3) as $item)
                        @include('partials.dashboard-service-row', ['item' => $item])
                    @endforeach
                </ul>
            </details>
        @endif
    @endif
</section>
