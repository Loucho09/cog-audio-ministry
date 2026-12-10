{{-- "Upcoming services": the next week of every branch, the member's own branch first. First 3 rows, the rest behind "Show all". $serviceGroups. --}}
@php
    $rows = collect($serviceGroups)->flatMap(fn ($group) => collect($group['occurrences'])->map(fn ($item) => $item + ['branch' => $group['branch'], 'is_own' => $group['is_own']]));
@endphp
<section data-reveal aria-labelledby="services-heading" class="ov-card ov-half">
    <div class="ov-card-head">
        <h2 id="services-heading" class="ov-title">{{ __('Upcoming services') }}</h2>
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
