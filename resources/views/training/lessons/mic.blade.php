{{-- Lesson 3 simulator: move the mic from 1 to 30 cm. Closer = louder and boomier (proximity effect), farther = thin and quiet.
     Logic: resources/js/training/index.js (level, kind mic). Good = meter in the blue zone (about 4 to 16 cm). TODO review: the good distance (about a fist). --}}
<div data-training-sim="level" data-kind="mic" data-cm="{{ __('training.lessons.mic.cm') }}"
    data-low="{{ __('training.lessons.mic.far') }}" data-good="{{ __('training.lessons.mic.good') }}" data-high="{{ __('training.lessons.mic.close') }}">
    <label for="mic-distance" class="t-label mt-4 block text-muted">{{ __('training.lessons.mic.distance') }}:
        <output data-sim-readout for="mic-distance" class="text-text">25 cm</output></label>
    <input id="mic-distance" type="range" min="1" max="30" value="25" step="1" data-sim-input class="mt-2 h-11 w-full cursor-pointer accent-primary">
    <div class="t-label flex justify-between text-muted" aria-hidden="true"><span>1 cm</span><span>30 cm</span></div>

    @include('training.partials.meter', ['label' => __('training.sim.level'), 'zone' => [round(42 / 66 * 100), round(54 / 66 * 100)]])
    <p data-sim-status aria-live="polite" class="mt-3 min-h-6 font-medium text-text"></p>

    @include('training.partials.audio-controls')
</div>
