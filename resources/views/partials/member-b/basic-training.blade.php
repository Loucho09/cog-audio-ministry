{{-- Basic training on the member home. $training = TrainingLessons::dashboard() or null (no access: nothing shows).
     $place: 'top' (banner slot above the cards) or 'card' (small card slot lower down).
     Not started or in progress: the banner at the top of the page (fresh = NEW + Start training; else progress + Continue training).
     All done: the small card with Open lessons. One action each. --}}
@if ($training && $place === 'top' && $training['stage'] !== 'done' && ! ($training['unlocked'] && $training['summary']['total'] === 0))
    @php $fresh = $training['fresh']; @endphp
    <section aria-labelledby="training-banner-heading" data-training-banner data-enter class="ov-card mh-train">
        <p class="mh-mono mh-caps mh-train-kicker">
            @if ($fresh)
                <span class="mh-train-new">{{ __('training.dashboard.new') }}</span>
            @elseif ($training['stage'] === 'orientation')
                {{ __('training.hub.stage_orientation') }} · {{ __('training.orientation.progress', ['read' => $training['orientation']['read'], 'total' => $training['orientation']['total']]) }}
            @else
                {{-- Same step count as the bar below (orientation + lessons), so the two never disagree. --}}
                {{ __('training.hub.stage_practical') }} · {{ __('training.dashboard.steps', ['done' => $training['steps_done'], 'total' => $training['steps_total']]) }}
            @endif
        </p>
        {{-- Same product title in every state, so the region keeps a meaningful accessible name. --}}
        <h2 id="training-banner-heading" class="mh-train-title">{{ __('training.dashboard.banner_title') }}</h2>
        <p class="ov-note">{{ $fresh ? __('training.dashboard.banner_pitch') : __('training.orientation.resume') }}</p>
        @unless ($fresh)
            <p class="mh-train-steps">
                <span class="mh-train-percent" aria-hidden="true">{{ __('training.hub.percent', ['percent' => $training['percent']]) }}</span>
                <span>{{ __('training.dashboard.steps', ['done' => $training['steps_done'], 'total' => $training['steps_total']]) }}</span>
            </p>
            <div class="mh-train-bar" role="progressbar" aria-label="{{ __('training.hub.progress_label') }}"
                aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $training['percent'] }}"
                aria-valuetext="{{ __('training.hub.steps', ['done' => $training['steps_done'], 'total' => $training['steps_total']]) }}">
                <div style="width: {{ $training['percent'] }}%"></div>
            </div>
        @endunless
        <a href="{{ $training['continue_url'] }}" class="ov-btn mh-train-btn" data-training-banner-link>{{ $fresh ? __('training.hub.start') : __('training.hub.continue') }}</a>
    </section>
@elseif ($training && $place === 'card' && $training['stage'] === 'done' && $training['summary']['total'] > 0)
    <section aria-labelledby="basic-training-heading" data-basic-training data-enter class="ov-card">
        <div class="ov-row">
            @include('partials.admin-home.ring', ['name' => 'heroicon-o-academic-cap'])
            <div class="ov-row-text">
                <p class="mh-mono mh-caps">{{ __('training.progress', $training['summary']) }}</p>
                <h2 id="basic-training-heading" class="ov-row-title">{{ __('training.dashboard.title') }}</h2>
                <p class="ov-note">{{ __('training.dashboard.all_done') }}</p>
                {{-- Small, secondary: the certificate page once every lesson's questions are passed (issued, or the practical is next). --}}
                @if ($training['summary']['quiz_passed'] >= $training['summary']['total'] && ! ($certificateRevoked ?? false))
                    <a href="{{ route('training.certificate') }}" class="ov-link mt-1 inline-flex min-h-11 items-center" data-basic-training-certificate>{{ __('training.dashboard.certificate') }}</a>
                @endif
            </div>
            <a href="{{ $training['continue_url'] }}" class="ov-btn ov-row-btn" data-basic-training-link>{{ __('training.dashboard.open') }}</a>
        </div>
    </section>
@endif
