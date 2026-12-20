{{-- "My serving history" at the bottom of My schedule (App\Services\ServingHistory): totals, then each past service the member
     served (accepted, already ended), newest first, one row per event. 10 more per "Show more" (?served=N, no JS).
     $servedTotals ['all', 'year'], $served ['rows', 'next']. --}}
<section data-reveal id="served" aria-labelledby="served-heading" class="ov-card">
    <div class="ov-card-head">
        <h2 id="served-heading" class="ov-title">{{ __('serving_history.title') }}</h2>
    </div>
    <p class="ov-note ov-card-sub">{{ __('serving_history.lead') }}</p>

    <p class="ov-row-title" data-served-total>{{ trans_choice('serving_history.total', $servedTotals['all'], ['count' => $servedTotals['all']]) }}</p>
    <p class="ov-note" data-served-year>{{ trans_choice('serving_history.year', $servedTotals['year'], ['count' => $servedTotals['year']]) }}</p>

    @if ($served['rows']->isEmpty())
        <p class="ov-empty">{{ __('serving_history.empty') }}</p>
    @else
        <ul class="ov-rows ov-rows-lined mh-rows" data-served-list>
            @foreach ($served['rows'] as $row)
                <li class="ov-row">
                    @include('partials.admin-home.ring', ['name' => 'heroicon-o-check'])
                    <div class="ov-row-text">
                        <p class="ov-row-title">{{ $row['event']->name }}</p>
                        <p class="ov-row-hint">
                            <time datetime="{{ $row['event']->starts_at->toIso8601String() }}">{{ $row['event']->starts_at->timezone(config('app.timezone'))->format('D, M j, Y') }}</time>
                            @if (filled($row['roles']))
                                · {{ $row['roles'] }}
                            @endif
                            @if ($row['event']->branch)
                                · {{ $row['event']->branch->name }}
                            @endif
                        </p>
                    </div>
                </li>
            @endforeach
        </ul>
        @if ($served['next'])
            <a href="{{ route('member.page', ['page' => 'duties', 'served' => $served['next']]) }}#served-heading" class="ov-link">{{ __('serving_history.more') }}</a>
        @endif
    @endif
</section>
