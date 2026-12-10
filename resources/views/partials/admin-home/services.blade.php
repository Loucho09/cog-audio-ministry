{{-- This week (pick 12.3): one fader per service. The cap sits at filled / total, the count is mono "3/4". A service with no spots set up has no cap.
     A cover that is still pending counts as filled and is said in words under the service name. First 8 services, then "+ N more".
     $services = Collection<ServiceFill> (AdminOverview), $links. --}}
@php
    $limit = 8;
    $rest = $services->slice($limit);
    $tz = config('app.timezone');
    $allSunday = $rest->every(fn ($fill) => $fill->event->starts_at->copy()->timezone($tz)->isSunday());
@endphp
<section aria-labelledby="services-heading" data-services data-enter class="ov-card ov-half">
    <div class="ov-card-head">
        <h2 id="services-heading" class="ov-title">{{ __('terms.admin_home.services') }}</h2>
        <a href="{{ $links['board'] }}" class="ov-link">{{ __('terms.admin_home.week_board') }}</a>
    </div>

    @if ($services->isEmpty())
        <p data-services-empty class="ov-empty">{{ __('terms.admin_home.services_none') }}</p>
    @else
        <ul class="ov-rows">
            @foreach ($services->take($limit) as $fill)
                <li data-service-row data-fill="{{ $fill->filled }}/{{ $fill->total }}" class="ov-fader" style="--fill: {{ $fill->total > 0 ? round($fill->filled / $fill->total * 100, 2) : 0 }}%">
                    <div class="ov-fader-name">
                        <span class="xl:hidden">{{ \App\Support\ServiceLabel::for($fill->event, \App\Support\ServiceLabel::MEDIUM) }}</span>
                        <span class="hidden xl:inline">{{ \App\Support\ServiceLabel::for($fill->event) }}</span>
                        @if ($fill->cover > 0)
                            <span data-cover-pending class="ov-fader-cover">{{ svg('heroicon-o-arrows-right-left', '', ['aria-hidden' => 'true']) }}{{ trans_choice('terms.admin_home.cover_pending', $fill->cover, ['count' => $fill->cover]) }}</span>
                        @endif
                    </div>
                    <span role="img" aria-label="{{ __('terms.admin_home.bar_label', ['filled' => $fill->filled, 'total' => $fill->total]) }}" class="ov-fader-track">@if ($fill->total > 0)<span class="ov-fader-cap"></span>@endif</span>
                    <span aria-hidden="true" class="ov-fader-count">{{ $fill->filled.'/'.$fill->total }}</span>
                </li>
            @endforeach
        </ul>
        @if ($rest->isNotEmpty())
            <p class="ov-note ov-more">{{ __($allSunday ? 'terms.admin_home.more_sunday_services' : 'terms.admin_home.more_services', ['count' => $rest->count()]) }}</p>
        @endif
    @endif
</section>
