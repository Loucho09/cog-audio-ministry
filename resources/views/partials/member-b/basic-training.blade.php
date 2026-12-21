{{-- Basic training on the member home. $training = TrainingLessons::dashboard() or null (no access: nothing shows).
     $place: 'top' (banner slot above the cards) or 'card' (small card slot lower down).
     Not started or in progress: the banner at the top of the page (fresh = NEW + Start training; else progress + Continue training).
     All done: the small card with Open lessons. One action each. --}}
@if ($training && $place === 'top' && $training['stage'] !== 'done')
    @php $fresh = $training['fresh']; @endphp
    <section aria-labelledby="training-banner-heading" data-training-banner data-enter class="ov-card mh-train">
        <p class="mh-mono mh-caps mh-train-kicker">
            @if ($fresh)
                <span class="mh-train-new">{{ __('training.dashboard.new') }}</span>
                {{ __('training.dashboard.banner_label') }}
            @elseif ($training['stage'] === 'orientation')
                {{ __('training.hub.stage_orientation') }} · {{ __('training.orientation.progress', ['read' => $training['orientation']['read'], 'total' => $training['orientation']['total']]) }}
            @else
                {{ __('training.hub.stage_practical') }} · {{ __('training.progress', $training['summary']) }}
            @endif
        </p>
        <h2 id="training-banner-heading" class="mh-train-title">{{ $fresh ? __('training.dashboard.banner_title') : __('training.orientation.resume') }}</h2>
        @if ($fresh)
            <p class="ov-note">{{ __('training.dashboard.banner_pitch') }}</p>
        @else
            <p class="mh-train-steps">
                <span class="mh-train-percent" aria-hidden="true">{{ __('training.hub.percent', ['percent' => $training['percent']]) }}</span>
                <span>{{ __('training.dashboard.steps', ['done' => $training['steps_done'], 'total' => $training['steps_total']]) }}</span>
            </p>
            <div class="mh-train-bar" role="progressbar" aria-label="{{ __('training.hub.progress_label') }}"
                aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $training['percent'] }}"
                aria-valuetext="{{ __('training.hub.steps', ['done' => $training['steps_done'], 'total' => $training['steps_total']]) }}">
                <div style="width: {{ $training['percent'] }}%"></div>
            </div>
        @endif
        <a href="{{ $training['continue_url'] }}" class="ov-btn mh-train-btn" data-training-banner-link>{{ $fresh ? __('training.hub.start') : __('training.hub.continue') }}</a>
    </section>
@elseif ($training && $place === 'card' && $training['stage'] === 'done')
    <section aria-labelledby="basic-training-heading" data-basic-training data-enter class="ov-card">
        <div class="ov-row">
            @include('partials.admin-home.ring', ['name' => 'heroicon-o-academic-cap'])
            <div class="ov-row-text">
                <p class="mh-mono mh-caps">{{ __('training.progress', $training['summary']) }}</p>
                <h2 id="basic-training-heading" class="ov-row-title">{{ __('training.dashboard.title') }}</h2>
                <p class="ov-note">{{ __('training.dashboard.all_done') }}</p>
            </div>
            <a href="{{ $training['continue_url'] }}" class="ov-btn ov-row-btn" data-basic-training-link>{{ __('training.dashboard.open') }}</a>
        </div>
    </section>
@endif
