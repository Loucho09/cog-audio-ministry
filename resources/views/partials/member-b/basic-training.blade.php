{{-- Basic training card on the member home (TrainingLessons). $lessonSummary = ['done', 'total'], $orientationStatus = orientationStatus(),
     $trainingContinueUrl = continueUrl(). Before the orientation is passed it shows the Stage 1 progress. One action: Continue training. --}}
@php $passed = $orientationStatus['passed']; @endphp
<section aria-labelledby="basic-training-heading" data-basic-training data-enter class="ov-card">
    <div class="ov-row">
        @include('partials.admin-home.ring', ['name' => 'heroicon-o-academic-cap'])
        <div class="ov-row-text">
            <p class="mh-mono mh-caps">
                {{ $passed
                    ? __('training.progress', $lessonSummary)
                    : __('training.orientation.stage').' · '.__('training.orientation.progress', ['read' => $orientationStatus['read'], 'total' => $orientationStatus['total']]) }}
            </p>
            <h2 id="basic-training-heading" class="ov-row-title">{{ __('training.dashboard.title') }}</h2>
            <p class="ov-note">
                @if (! $passed)
                    {{ __('training.dashboard.orientation_note') }}
                @elseif ($lessonSummary['done'] >= $lessonSummary['total'])
                    {{ __('training.dashboard.all_done') }}
                @else
                    {{ __('training.dashboard.note') }}
                @endif
            </p>
        </div>
        <a href="{{ $trainingContinueUrl }}" class="ov-btn ov-row-btn" data-basic-training-link>{{ $passed && $lessonSummary['done'] >= $lessonSummary['total'] ? __('training.dashboard.open') : __('training.dashboard.continue') }}</a>
    </div>
</section>
